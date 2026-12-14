import process from 'node:process';
import { PassThrough } from 'node:stream';

// Symfony Process closes stdin on launch. Playwright interprets EOF as a shutdown request.
// Keep the Pest server alive only while its parent is running.
if (process.argv.includes('run-server')) {
    Object.defineProperty(process, 'stdin', { value: new PassThrough() });
    const parent = process.ppid;

    setInterval(() => {
        try {
            process.kill(parent, 0);
        } catch {
            process.exit(0);
        }
    }, 1000).unref();
}
