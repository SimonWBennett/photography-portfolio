import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { cn } from '@/lib/utils';

type PhotoInformationProps = {
    exif: Record<string, unknown> | null;
    className?: string;
};

const photoInformationFields = [
    ['IFD0.Make', 'Manufacturer'],
    ['IFD0.Model', 'Camera Model'],
    ['EXIF.UndefinedTag:0xA434', 'Lens'],
    ['EXIF.FNumber', 'Aperture'],
    ['EXIF.FocalLength', 'Focal Length'],
    ['EXIF.ExposureTime', 'Shutter Speed'],
    ['EXIF.ISOSpeedRatings', 'ISO'],
    ['EXIF.DateTimeOriginal', 'Date Taken'],
] as const;

function formatExifNumber(
    value: unknown,
    format: (number: number) => string,
): unknown {
    if (typeof value !== 'string' && typeof value !== 'number') {
        return value;
    }

    const parts = String(value).split('/');

    if (parts.length > 2 || parts.some((part) => part.trim() === '')) {
        return value;
    }

    const number =
        Number(parts[0]) / (parts.length === 2 ? Number(parts[1]) : 1);

    return Number.isFinite(number) && number > 0 ? format(number) : value;
}

function formatDateTaken(value: unknown): unknown {
    if (typeof value !== 'string') {
        return value;
    }

    const match = /^(\d{4}):(\d{2}):(\d{2})(?:\s|$)/.exec(value);

    if (!match) {
        return value;
    }

    const year = Number(match[1]);
    const month = Number(match[2]);
    const day = Number(match[3]);
    const date = new Date(Date.UTC(year, month - 1, day));

    if (
        date.getUTCFullYear() !== year ||
        date.getUTCMonth() !== month - 1 ||
        date.getUTCDate() !== day
    ) {
        return value;
    }

    const suffix =
        day % 100 >= 11 && day % 100 <= 13
            ? 'th'
            : ({ 1: 'st', 2: 'nd', 3: 'rd' }[day % 10] ?? 'th');
    const monthName = date.toLocaleDateString('en-GB', {
        month: 'long',
        timeZone: 'UTC',
    });

    return `${day}${suffix} ${monthName} ${year}`;
}

export default function PhotoInformation({
    exif,
    className,
}: PhotoInformationProps) {
    const exifEntries = photoInformationFields
        .filter(([field]) => exif?.[field] != null)
        .map(([field, label]) => {
            const value = exif?.[field];

            return [
                label,
                field === 'EXIF.FNumber'
                    ? formatExifNumber(
                          exif?.[field],
                          (number) => `f/${number.toFixed(1)}`,
                      )
                    : field === 'EXIF.FocalLength'
                      ? formatExifNumber(
                            exif?.[field],
                            (number) => `${Number(number.toFixed(1))}mm`,
                        )
                      : field === 'EXIF.ExposureTime'
                        ? formatExifNumber(exif?.[field], (number) =>
                              number < 1
                                  ? `${typeof value === 'string' && value.includes('/') ? value : `1/${Number((1 / number).toPrecision(6))}`} seconds`
                                  : `${Number(number.toPrecision(6))} seconds`,
                          )
                        : field === 'EXIF.DateTimeOriginal'
                          ? formatDateTaken(value)
                          : value,
            ] as const;
        });

    return (
        <Card
            className={cn(
                'min-w-0 gap-3 border-0 bg-transparent shadow-none',
                className,
            )}
        >
            <CardHeader>
                <CardTitle className="text-sm">Photo Information</CardTitle>
            </CardHeader>
            <CardContent>
                {exifEntries.length > 0 ? (
                    <dl className="grid grid-cols-4 gap-4">
                        {exifEntries.map(([field, value]) => (
                            <div key={field} className="min-w-0">
                                <dt className="text-sm font-medium text-muted-foreground">
                                    {field}
                                </dt>
                                <dd className="mt-1 text-sm break-words whitespace-pre-wrap">
                                    {typeof value === 'string' ||
                                    typeof value === 'number'
                                        ? value
                                        : JSON.stringify(value)}
                                </dd>
                            </div>
                        ))}
                    </dl>
                ) : (
                    <p className="text-sm text-muted-foreground">
                        No EXIF data is available for this photo.
                    </p>
                )}
            </CardContent>
        </Card>
    );
}
