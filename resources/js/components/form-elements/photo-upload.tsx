import * as React from 'react';

import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';

type PhotoUploadProps = Omit<
    React.ComponentProps<'input'>,
    'accept' | 'multiple' | 'onChange' | 'type' | 'value'
> & {
    maxSize: number;
    onFileSelected?: (file: File | null) => void;
};

const acceptedMimeTypes = new Set(['image/jpeg', 'image/png']);

function formatFileSize(bytes: number): string {
    if (bytes < 1024 * 1024) {
        return `${Math.round(bytes / 1024)} KB`;
    }

    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

export default function PhotoUpload({
    className,
    disabled = false,
    id,
    maxSize,
    onFileSelected,
    'aria-describedby': ariaDescribedBy,
    ...inputProps
}: PhotoUploadProps) {
    const generatedId = React.useId();
    const inputId = id ?? `photo-upload-${generatedId}`;
    const inputRef = React.useRef<HTMLInputElement>(null);
    const dragDepth = React.useRef(0);

    const [file, setFile] = React.useState<File | null>(null);
    const [error, setError] = React.useState<string | null>(null);
    const [isDragging, setIsDragging] = React.useState(false);

    const [previewUrl, setPreviewUrl] = React.useState<string | null>(null);
    const previewUrlRef = React.useRef<string | null>(null);

    React.useEffect(() => {
        return () => {
            if (previewUrlRef.current) {
                URL.revokeObjectURL(previewUrlRef.current);
            }
        };
    }, []);

    // React.useEffect(() => {
    //     if (!file) {
    //         setPreviewUrl(null);
    //
    //         return;
    //     }
    //
    //     const objectUrl = URL.createObjectURL(file);
    //     setPreviewUrl(objectUrl);
    //
    //     return () => {
    //         URL.revokeObjectURL(objectUrl);
    //     };
    // }, [file]);

    const resetInput = () => {
        if (inputRef.current) {
            inputRef.current.value = '';
        }
    };

    const clearFile = () => {
        setSelectedFile(null);
        setError(null);
        resetInput();
    };

    const handleFiles = (files: FileList | null) => {
        if (disabled || !files?.length) {
            return;
        }

        const selectedFiles = Array.from(files);

        if (selectedFiles.length !== 1) {
            setSelectedFile(null);
            setError('Please select exactly one image.');
            resetInput();

            return;
        }

        const selectedFile = selectedFiles[0];

        if (!acceptedMimeTypes.has(selectedFile.type)) {
            setSelectedFile(null);
            setError('Please select a JPEG or PNG image.');
            resetInput();

            return;
        }

        if (selectedFile.size > maxSize) {
            setSelectedFile(null);
            setError(
                `The selected image must be no larger than ${formatFileSize(maxSize)}.`,
            );
            resetInput();

            return;
        }

        setSelectedFile(selectedFile);
        setError(null);
    };

    const handleDragEnter = (event: React.DragEvent<HTMLLabelElement>) => {
        event.preventDefault();

        if (disabled) {
            return;
        }

        dragDepth.current += 1;
        setIsDragging(true);
    };

    const handleDragLeave = (event: React.DragEvent<HTMLLabelElement>) => {
        event.preventDefault();

        if (disabled) {
            return;
        }

        dragDepth.current = Math.max(0, dragDepth.current - 1);

        if (dragDepth.current === 0) {
            setIsDragging(false);
        }
    };

    const handleDragOver = (event: React.DragEvent<HTMLLabelElement>) => {
        event.preventDefault();

        if (!disabled) {
            event.dataTransfer.dropEffect = 'copy';
        }
    };

    const handleDrop = (event: React.DragEvent<HTMLLabelElement>) => {
        event.preventDefault();

        dragDepth.current = 0;
        setIsDragging(false);

        handleFiles(event.dataTransfer.files);
    };

    const setSelectedFile = (selectedFile: File | null) => {
        if (previewUrlRef.current) {
            URL.revokeObjectURL(previewUrlRef.current);
            previewUrlRef.current = null;
        }

        if (!selectedFile) {
            setFile(null);
            resetInput();
            onFileSelected?.(null);
            setPreviewUrl(null);

            return;
        }

        const objectUrl = URL.createObjectURL(selectedFile);

        previewUrlRef.current = objectUrl;

        setFile(selectedFile);
        setPreviewUrl(objectUrl);
        onFileSelected?.(selectedFile);
    };

    const describedBy =
        [ariaDescribedBy, error ? `${inputId}-error` : undefined]
            .filter(Boolean)
            .join(' ') || undefined;

    return (
        <div className="w-full">
            <label
                htmlFor={inputId}
                onDragEnter={handleDragEnter}
                onDragLeave={handleDragLeave}
                onDragOver={handleDragOver}
                onDrop={handleDrop}
                className={cn(
                    'flex min-h-48 w-full cursor-pointer flex-col items-center justify-center rounded-lg border-2 border-dashed p-6 text-center transition-colors',
                    'border-muted-foreground/25 hover:border-muted-foreground/50',
                    isDragging && 'border-primary bg-primary/10',
                    error && 'border-destructive',
                    disabled && 'cursor-not-allowed opacity-50',
                )}
                aria-disabled={disabled}
            >
                <Input
                    {...inputProps}
                    ref={inputRef}
                    id={inputId}
                    type="file"
                    accept="image/jpeg,image/png"
                    multiple={false}
                    disabled={disabled}
                    className={cn('sr-only', className)}
                    aria-invalid={Boolean(error)}
                    aria-describedby={describedBy}
                    onChange={(event) => handleFiles(event.currentTarget.files)}
                />

                {previewUrl ? (
                    <img
                        src={previewUrl}
                        alt={file?.name ?? 'Selected photo'}
                        className="max-w-full rounded-md object-contain"
                    />
                ) : (
                    <>
                        <p className="font-medium">
                            Drop a JPEG or PNG image here
                        </p>
                        <p className="mt-1 text-sm text-muted-foreground">
                            or click to browse
                        </p>
                    </>
                )}
            </label>

            {file && (
                <Button
                    type="button"
                    variant="link"
                    size="sm"
                    className="mt-2 px-0"
                    onClick={clearFile}
                    disabled={disabled}
                >
                    Remove selected image
                </Button>
            )}

            {error && (
                <p
                    id={`${inputId}-error`}
                    className="mt-2 text-sm text-destructive"
                    role="alert"
                >
                    {error}
                </p>
            )}
        </div>
    );
}
