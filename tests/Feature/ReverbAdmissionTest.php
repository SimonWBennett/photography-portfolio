<?php

use App\Actions\Users\RevokeSessionsAction;
use App\Actions\Users\UpdatePermissionsAction;
use App\Data\PermissionBitmap;
use App\Enums\ImageStatus;
use App\Events\ImageStatusUpdated;
use App\Models\User;
use App\Support\ImageChannel;
use GuzzleHttp\Client;
use GuzzleHttp\Promise\FulfilledPromise;
use GuzzleHttp\Psr7\Message;
use Illuminate\Broadcasting\Broadcasters\PusherBroadcaster;
use Illuminate\Support\Facades\Broadcast;
use Laravel\Reverb\Contracts\ApplicationProvider;
use Laravel\Reverb\Servers\Reverb\Factory;
use Laravel\Reverb\Servers\Reverb\Http\Server;
use Psr\Http\Message\RequestInterface;
use Pusher\Pusher;
use Ratchet\RFC6455\Messaging\Frame;
use React\EventLoop\StreamSelectLoop;
use React\Socket\Connection;
use React\Socket\ServerInterface;

beforeEach(function () {
    $this->startReverb = function (array $environment = []): Server {
        $environment += [
            'APP_URL' => 'https://portfolio.test:8443',
            'REVERB_HOST' => 'socket.test',
            'REVERB_APP_ID' => 'admission-test',
            'REVERB_APP_KEY' => bin2hex(random_bytes(16)),
            'REVERB_APP_SECRET' => bin2hex(random_bytes(32)),
            'REVERB_SCALING_ENABLED' => 'false',
            'REVERB_SERVER_PATH' => '',
        ];

        $serverEnvironment = $_SERVER;
        $processEnvironment = $_ENV;
        $limitNames = [
            'REVERB_APP_RATE_LIMITING_ENABLED',
            'REVERB_APP_RATE_LIMIT_TERMINATE',
            'REVERB_APP_RATE_LIMIT_MAX_ATTEMPTS',
            'REVERB_APP_RATE_LIMIT_DECAY_SECONDS',
            'REVERB_APP_MAX_CONNECTIONS',
            'REVERB_APP_MAX_CHANNELS_PER_CONNECTION',
            'REVERB_APP_MAX_MESSAGE_SIZE',
            'REVERB_MAX_REQUEST_SIZE',
        ];
        $originalLimits = [];
        try {
            foreach ($limitNames as $name) {
                $originalLimits[$name] = getenv($name);
                putenv($name);
                unset($_SERVER[$name], $_ENV[$name]);
            }
            $_SERVER = $environment + $_SERVER;
            $reverb = require config_path('reverb.php');
        } finally {
            $_SERVER = $serverEnvironment;
            $_ENV = $processEnvironment;
            foreach ($originalLimits as $name => $value) {
                putenv($value === false ? $name : "$name=$value");
            }
        }

        config(['reverb' => $reverb]);
        $this->reverbApplication = app(ApplicationProvider::class)->all()->sole();
        $socket = Mockery::mock(ServerInterface::class);
        $socket->shouldReceive('on')->with('connection', Mockery::type(Server::class))->once();

        // Reverb normally manages garbage collection for its long-running process.
        $wasEnabled = gc_enabled();
        try {
            return new Server($socket, Factory::makePusherRouter(''), $reverb['servers']['reverb']['max_request_size'], new StreamSelectLoop);
        } finally {
            if ($wasEnabled) {
                gc_enable();
            }
        }
    };
});

it('configures the SEC-004 resource defaults', function () {
    ($this->startReverb)();
    $application = $this->reverbApplication;

    expect($application->maxConnections())->toBe(50)
        ->and($application->maxChannelsPerConnection())->toBe(5)
        ->and($application->maxMessageSize())->toBe(10_000)
        ->and(config('reverb.servers.reverb.max_request_size'))->toBe(10_000)
        ->and($application->rateLimiting())->toBe([
            'enabled' => true,
            'max_attempts' => 60,
            'decay_seconds' => 60,
            'terminate_on_limit' => true,
        ]);
});

it('admits the application hostname through Reverb', function (string $appUrl, string $origin) {
    $server = ($this->startReverb)(['APP_URL' => $appUrl]);
    $client = ReverbAdmissionClient::upgrade($server, $this->reverbApplication->key(), $origin);

    expect($client->event()['event'])->toBe('pusher:connection_established')
        ->and($client->closed)->toBeFalse();
})->with([
    'production' => ['https://portfolio.test:8443', 'https://portfolio.test:8443'],
    'local' => ['http://localhost:8000', 'http://localhost:8000'],
]);

it('rejects unapproved and missing origins', function (?string $origin) {
    $server = ($this->startReverb)();
    $client = ReverbAdmissionClient::upgrade($server, $this->reverbApplication->key(), $origin);

    expect($client->event())->event->toBe('pusher:error')->data->code->toBe(4009)
        ->and($client->closed)->toBeTrue();
})->with([
    'unrelated' => ['https://other.test'],
    'Reverb hostname' => ['https://socket.test'],
    'subdomain' => ['https://sub.portfolio.test'],
    'opaque' => ['null'],
    'missing' => [null],
]);

it('fails closed when APP_URL has no valid application hostname', function (string $appUrl) {
    $server = ($this->startReverb)(['APP_URL' => $appUrl]);
    $client = ReverbAdmissionClient::upgrade($server, $this->reverbApplication->key());

    expect($client->event()['data']['code'])->toBe(4009)
        ->and($client->closed)->toBeTrue();
})->with(['(null)', '', '/portfolio', 'https://*', 'https://*.test']);

it('enforces the per-connection message budget and terminates the offending connection', function () {
    $this->freezeTime();
    $server = ($this->startReverb)([
        'REVERB_APP_RATE_LIMIT_MAX_ATTEMPTS' => '2',
        'REVERB_APP_RATE_LIMIT_DECAY_SECONDS' => '3',
    ]);
    $key = $this->reverbApplication->key();
    $client = ReverbAdmissionClient::upgrade($server, $key);
    $other = ReverbAdmissionClient::upgrade($server, $key);
    $client->event();
    $other->event();

    for ($attempt = 0; $attempt < 2; $attempt++) {
        $client->send('pusher:ping');
        expect($client->event()['event'])->toBe('pusher:pong');
    }
    $this->travel(4)->seconds();
    $client->send('pusher:ping');
    expect($client->event()['event'])->toBe('pusher:pong');
    $client->send('pusher:ping');
    expect($client->event()['event'])->toBe('pusher:pong');

    $client->send('pusher:ping');
    $other->send('pusher:ping');

    expect($client->closed)->toBeTrue()
        ->and($other->event()['event'])->toBe('pusher:pong');
});

it('enforces the connection quota and frees a slot when a connection closes', function () {
    $server = ($this->startReverb)(['REVERB_APP_MAX_CONNECTIONS' => '1']);
    $key = $this->reverbApplication->key();
    $first = ReverbAdmissionClient::upgrade($server, $key);
    $second = ReverbAdmissionClient::upgrade($server, $key);

    expect($first->event()['event'])->toBe('pusher:connection_established')
        ->and($second->event()['data']['code'])->toBe(4004)
        ->and($second->closed)->toBeTrue();

    $first->end();
    $replacement = ReverbAdmissionClient::upgrade($server, $key);

    expect($replacement->event()['event'])->toBe('pusher:connection_established');
});

it('enforces the channel quota and frees a slot on unsubscribe', function () {
    $server = ($this->startReverb)(['REVERB_APP_MAX_CHANNELS_PER_CONNECTION' => '1']);
    $client = ReverbAdmissionClient::upgrade($server, $this->reverbApplication->key());
    $client->event();

    $client->send('pusher:subscribe', ['channel' => 'first']);
    expect($client->event()['event'])->toBe('pusher_internal:subscription_succeeded');

    $client->send('pusher:subscribe', ['channel' => 'second']);
    expect($client->event())->event->toBe('pusher:subscription_error')->data->type->toBe('LimitReached');

    $client->send('pusher:unsubscribe', ['channel' => 'first']);
    $client->send('pusher:subscribe', ['channel' => 'second']);
    expect($client->event()['event'])->toBe('pusher_internal:subscription_succeeded');
});

it('rejects oversized WebSocket messages', function () {
    $server = ($this->startReverb)(['REVERB_APP_MAX_MESSAGE_SIZE' => '256']);
    $client = ReverbAdmissionClient::upgrade($server, $this->reverbApplication->key());
    $client->event();

    $client->send('pusher:ping', ['padding' => str_repeat('a', 256)]);

    $close = $client->frame();
    expect($close->getOpcode())->toBe(Frame::OP_CLOSE)
        ->and($close->getPayload())->toStartWith(pack('n', Frame::CLOSE_TOO_BIG))
        ->and($client->closed)->toBeTrue();
});

it('rejects oversized HTTP requests before upgrade', function () {
    $server = ($this->startReverb)(['REVERB_MAX_REQUEST_SIZE' => '256']);
    $client = ReverbAdmissionClient::upgrade($server, $this->reverbApplication->key(), padding: str_repeat('a', 256));

    expect($client->writes[0])->toStartWith('HTTP/1.1 413')
        ->and($client->closed)->toBeTrue();
});

it('keeps private image broadcasts working across connection admission and revocation', function (string $revocation) {
    $server = ($this->startReverb)(['REVERB_APP_ACCEPT_CLIENT_EVENTS_FROM' => 'all']);
    $application = $this->reverbApplication;
    $key = $application->key();
    $pusher = new Pusher($key, $application->secret(), $application->id(), ['host' => 'socket.test'], new Client([
        'handler' => function (RequestInterface $request) use ($server): FulfilledPromise {
            $transport = new ReverbAdmissionClient;
            $server($transport);
            $transport->emit('data', [Message::toString($request)]);

            return new FulfilledPromise(Message::parseResponse($transport->writes[0]));
        },
    ]));
    Broadcast::extend('reverb', fn () => new PusherBroadcaster($pusher));
    config(['broadcasting.default' => 'reverb']);
    require base_path('routes/channels.php');

    $reader = User::factory()->withTwoFactor()->create(['permissions' => '40']);
    $manager = User::factory()->administrator()->withTwoFactor()->create();
    $this->actingAs($reader)->withSession([
        'auth.two_factor_user' => $reader->id,
        'auth.session_version' => $reader->session_version,
    ]);
    $channel = 'private-'.ImageChannel::name();
    $client = ReverbAdmissionClient::upgrade($server, $key);
    $peer = ReverbAdmissionClient::upgrade($server, $key);

    $authorizations = [];
    foreach ([$client, $peer] as $subscriber) {
        $socketId = $subscriber->event()['data']['socket_id'];
        $auth = $this->postJson('/broadcasting/auth', ['socket_id' => $socketId, 'channel_name' => $channel])
            ->assertOk()->json('auth');
        $authorizations[] = $auth;
        $subscriber->send('pusher:subscribe', ['channel' => $channel, 'auth' => $auth]);
        expect($subscriber->event()['event'])->toBe('pusher_internal:subscription_succeeded');
    }

    $client->send('client-image-update', ['status' => 'complete'], $channel);
    expect($client->event()['data']['code'])->toBe(4301)
        ->and($peer->writes)->toBeEmpty();

    foreach ([ImageStatus::PROCESSING, ImageStatus::COMPLETE] as $status) {
        ImageStatusUpdated::dispatch('lake', $status);
        foreach ([$client, $peer] as $subscriber) {
            expect($subscriber->event())->toMatchArray([
                'event' => ImageStatusUpdated::class,
                'channel' => $channel,
                'data' => ['imageSlug' => 'lake', 'status' => $status->value],
            ]);
        }
    }

    match ($revocation) {
        'session' => app(RevokeSessionsAction::class)->handle($reader),
        'permission' => app(UpdatePermissionsAction::class)->handle($manager, $reader, PermissionBitmap::fromHex('00')),
    };

    $nextChannel = 'private-'.ImageChannel::name();
    expect($nextChannel)->not->toBe($channel);
    ImageStatusUpdated::dispatch('lake', ImageStatus::FAILED);
    expect($client->writes)->toBeEmpty()->and($peer->writes)->toBeEmpty();

    $client->end();
    $reconnected = ReverbAdmissionClient::upgrade($server, $key);
    $newSocketId = $reconnected->event()['data']['socket_id'];
    $reconnected->send('pusher:subscribe', ['channel' => $channel, 'auth' => $authorizations[0]]);
    expect($reconnected->event()['data']['code'])->toBe(4009);

    $this->actingAs($reader->fresh())->postJson('/broadcasting/auth', [
        'socket_id' => $newSocketId,
        'channel_name' => $nextChannel,
    ])->assertForbidden();

    $nextAuth = $this->actingAs($manager)->withSession([
        'auth.two_factor_user' => $manager->id,
        'auth.session_version' => $manager->session_version,
    ])->postJson('/broadcasting/auth', [
        'socket_id' => $newSocketId,
        'channel_name' => $nextChannel,
    ])->assertOk()->json('auth');
    $reconnected->send('pusher:subscribe', ['channel' => $nextChannel, 'auth' => $nextAuth]);
    expect($reconnected->event()['event'])->toBe('pusher_internal:subscription_succeeded');
})->with(['session', 'permission']);

// Reverb handles HTTP, WebSocket frames and Pusher events. Only the socket transport is simulated.
final class ReverbAdmissionClient extends Connection
{
    public array $writes = [];

    public bool $closed = false;

    public function __construct()
    {
        $this->stream = spl_object_id($this);
    }

    public function write($data): bool
    {
        if ($this->closed) {
            return false;
        }

        $this->writes[] = $data;

        return true;
    }

    public function end($data = null): void
    {
        if ($this->closed) {
            return;
        }

        $this->closed = true;
        $this->emit('close');
        $this->removeAllListeners();
    }

    public static function upgrade(Server $server, string $key, ?string $origin = 'https://portfolio.test:8443', string $padding = ''): self
    {
        $client = new self;
        $server($client);
        $headers = [
            "GET /app/{$key} HTTP/1.1",
            'Host: socket.test',
            'Upgrade: websocket',
            'Connection: Upgrade',
            'Sec-WebSocket-Version: 13',
            'Sec-WebSocket-Key: '.base64_encode(random_bytes(16)),
        ];

        if ($origin !== null) {
            $headers[] = 'Origin: '.$origin;
        }
        if ($padding !== '') {
            $headers[] = 'X-Padding: '.$padding;
        }

        $client->emit('data', [implode("\r\n", $headers)."\r\n\r\n"]);
        if (str_starts_with($client->writes[0], 'HTTP/1.1 101')) {
            array_shift($client->writes);
        }

        return $client;
    }

    public function send(string $event, array $data = [], ?string $channel = null): void
    {
        $payload = ['event' => $event, 'data' => $data];

        if ($channel !== null) {
            $payload['channel'] = $channel;
        }

        $frame = new Frame(json_encode($payload, JSON_THROW_ON_ERROR));
        $this->emit('data', [$frame->maskPayload()->getContents()]);
    }

    public function frame(): Frame
    {
        expect($this->writes)->not->toBeEmpty();
        $frame = new Frame;
        $frame->addBuffer(array_shift($this->writes));

        return $frame;
    }

    public function event(): array
    {
        $event = json_decode($this->frame()->getPayload(), true, flags: JSON_THROW_ON_ERROR);

        if (isset($event['data'])) {
            $event['data'] = json_decode($event['data'], true, flags: JSON_THROW_ON_ERROR);
        }

        return $event;
    }
}
