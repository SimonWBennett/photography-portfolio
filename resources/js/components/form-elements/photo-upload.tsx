import * as React from 'react';

import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';

type PhotoUploadProps = Omit<
    React.ComponentProps<'input'>,
    'accept' | 'className' | 'multiple' | 'onChange' | 'type' | 'value'
> & {
    className?: string;
    inputClassName?: string;
    maxSizeBytes: number;
    initialPreviewUrl?: string | null;
    allowRemove?: boolean;
    onFileSelected?: (file: File | null) => void;
};

type PhotoSelection = {
    file: File;
    previewUrl: string;
};

const acceptedMimeTypes = new Set(['image/jpeg', 'image/jpg']);

function formatFileSize(bytes: number): string {
    if (bytes < 1024 * 1024) {
        return `${Math.round(bytes / 1024)} KB`;
    }

    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

export default function PhotoUpload({
    allowRemove = true,
    className,
    disabled = false,
    id,
    inputClassName,
    initialPreviewUrl,
    maxSizeBytes,
    onFileSelected,
    'aria-describedby': ariaDescribedBy,
    ...inputProps
}: PhotoUploadProps) {
    const generatedId = React.useId();
    const inputId = id ?? `photo-upload-${generatedId}`;
    const inputRef = React.useRef<HTMLInputElement>(null);
    const dragDepth = React.useRef(0);
    const suppressPickerClick = React.useRef(false);

    const [selection, setSelection] = React.useState<PhotoSelection | null>(
        null,
    );
    const [error, setError] = React.useState<string | null>(null);
    const [isDragging, setIsDragging] = React.useState(false);

    const previewUrlRef = React.useRef<string | null>(null);

    React.useEffect(() => {
        return () => {
            if (previewUrlRef.current) {
                URL.revokeObjectURL(previewUrlRef.current);
            }
        };
    }, []);

    const resetInput = () => {
        if (inputRef.current) {
            inputRef.current.value = '';
        }
    };

    const updateSelection = (selectedFile: File | null) => {
        if (previewUrlRef.current) {
            URL.revokeObjectURL(previewUrlRef.current);
            previewUrlRef.current = null;
        }

        if (!selectedFile) {
            setSelection(null);
            resetInput();
            onFileSelected?.(null);

            return;
        }

        const previewUrl = URL.createObjectURL(selectedFile);

        previewUrlRef.current = previewUrl;

        setSelection({ file: selectedFile, previewUrl });
        onFileSelected?.(selectedFile);
    };

    const clearFile = () => {
        updateSelection(null);
        setError(null);
    };

    const handleFiles = (files: FileList | null) => {
        if (disabled || !files?.length) {
            return;
        }

        if (files.length !== 1) {
            setError('Please select exactly one image.');
            resetInput();

            return;
        }

        const selectedFile = files[0];

        if (!acceptedMimeTypes.has(selectedFile.type)) {
            setError('Please select a JPEG image.');
            resetInput();

            return;
        }

        if (selectedFile.size > maxSizeBytes) {
            setError(
                `The selected image must be no larger than ${formatFileSize(maxSizeBytes)}.`,
            );
            resetInput();

            return;
        }

        updateSelection(selectedFile);
        setError(null);
    };

    const isFileDrag = (event: React.DragEvent<HTMLLabelElement>) =>
        event.dataTransfer.types.includes('Files');

    const handleDragEnter = (event: React.DragEvent<HTMLLabelElement>) => {
        if (!isFileDrag(event) || disabled) {
            return;
        }

        event.preventDefault();
        dragDepth.current += 1;
        setIsDragging(true);
    };

    const handleDragLeave = (event: React.DragEvent<HTMLLabelElement>) => {
        if (disabled || dragDepth.current === 0) {
            return;
        }

        event.preventDefault();
        dragDepth.current = Math.max(0, dragDepth.current - 1);

        if (dragDepth.current === 0) {
            setIsDragging(false);
        }
    };

    const handleDragOver = (event: React.DragEvent<HTMLLabelElement>) => {
        if (!isFileDrag(event) || disabled) {
            return;
        }

        event.preventDefault();
        event.dataTransfer.dropEffect = 'copy';
    };

    const handleDrop = (event: React.DragEvent<HTMLLabelElement>) => {
        if (!isFileDrag(event)) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();
        suppressPickerClick.current = true;
        dragDepth.current = 0;
        setIsDragging(false);

        handleFiles(event.dataTransfer.files);
    };

    const describedBy =
        [ariaDescribedBy, error ? `${inputId}-error` : undefined]
            .filter(Boolean)
            .join(' ') || undefined;

    return (
        <div className={cn('w-full', className)}>
            <label
                htmlFor={inputId}
                onDragEnter={handleDragEnter}
                onDragLeave={handleDragLeave}
                onDragOver={handleDragOver}
                onDrop={handleDrop}
                onPointerDown={() => {
                    suppressPickerClick.current = false;
                }}
                onKeyDown={(event) => {
                    if (event.key === 'Enter' || event.key === ' ') {
                        suppressPickerClick.current = false;
                    }
                }}
                onClickCapture={(event) => {
                    if (suppressPickerClick.current) {
                        event.preventDefault();
                        event.stopPropagation();
                    }
                }}
                className={cn(
                    'relative flex h-[400px] w-full cursor-pointer flex-col items-center justify-center overflow-hidden rounded-lg border-2 border-dashed bg-charcoal p-6 text-center text-white transition-colors',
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
                    accept="image/jpeg,image/jpg"
                    multiple={false}
                    disabled={disabled}
                    className={cn(
                        'sr-only h-px w-px border-0 p-0',
                        inputClassName,
                    )}
                    aria-invalid={Boolean(error)}
                    aria-describedby={describedBy}
                    onChange={(event) => handleFiles(event.currentTarget.files)}
                />

                {selection || initialPreviewUrl ? (
                    <img
                        src={selection?.previewUrl ?? initialPreviewUrl!}
                        alt="Photo preview"
                        className="h-full min-h-0 max-w-full rounded-md object-contain"
                    />
                ) : (
                    <>
                        <p className="font-medium">Drop a JPEG image here</p>
                        <p className="mt-1 text-sm text-muted-foreground">
                            or click to browse
                        </p>
                    </>
                )}
            </label>

            {selection && allowRemove && (
                <Button
                    type="button"
                    variant="link"
                    size="sm"
                    className="mt-2 cursor-pointer px-0"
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
