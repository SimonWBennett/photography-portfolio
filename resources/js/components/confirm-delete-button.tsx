import { useRef, useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { cn } from '@/lib/utils';

type ConfirmDeleteButtonProps = {
    label: string;
    title: string;
    description: string;
    onConfirm: () => void;
    disabled?: boolean;
    size?: 'default' | 'sm';
    variant?: 'destructive' | 'outline';
    className?: string;
};

export default function ConfirmDeleteButton({
    label,
    title,
    description,
    onConfirm,
    disabled = false,
    size = 'default',
    variant = 'destructive',
    className,
}: ConfirmDeleteButtonProps) {
    const [open, setOpen] = useState(false);
    const cancelButton = useRef<HTMLButtonElement>(null);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button
                    type="button"
                    variant={variant}
                    size={size}
                    disabled={disabled}
                    className={cn(
                        'cursor-pointer transition-[color,box-shadow] hover:shadow-md disabled:bg-zinc-200 disabled:text-zinc-600 disabled:opacity-100 disabled:shadow-none',
                        variant === 'outline' &&
                            'border-red-600 bg-background text-red-600 hover:bg-background hover:text-red-700 disabled:border-zinc-200',
                        className,
                    )}
                >
                    {label}
                </Button>
            </DialogTrigger>
            <DialogContent
                onOpenAutoFocus={(event) => {
                    event.preventDefault();
                    cancelButton.current?.focus();
                }}
            >
                <DialogHeader>
                    <DialogTitle>{title}</DialogTitle>
                    <DialogDescription>
                        {description} This action cannot be undone.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <DialogClose asChild>
                        <Button
                            ref={cancelButton}
                            type="button"
                            variant="outline"
                            className="cursor-pointer"
                        >
                            Cancel
                        </Button>
                    </DialogClose>
                    <Button
                        type="button"
                        variant="destructive"
                        disabled={disabled}
                        className="cursor-pointer transition-[color,box-shadow] hover:shadow-md disabled:bg-zinc-200 disabled:text-zinc-600 disabled:opacity-100 disabled:shadow-none"
                        onClick={() => {
                            setOpen(false);
                            onConfirm();
                        }}
                    >
                        Confirm deletion
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
