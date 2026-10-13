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

type ConfirmDeleteButtonProps = {
    label: string;
    title: string;
    description: string;
    onConfirm: () => void;
    disabled?: boolean;
    size?: 'default' | 'sm';
};

export default function ConfirmDeleteButton({
    label,
    title,
    description,
    onConfirm,
    disabled = false,
    size = 'default',
}: ConfirmDeleteButtonProps) {
    const [open, setOpen] = useState(false);
    const cancelButton = useRef<HTMLButtonElement>(null);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button
                    type="button"
                    variant="destructive"
                    size={size}
                    disabled={disabled}
                    className="cursor-pointer transition-[color,box-shadow] hover:shadow-md"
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
                        className="cursor-pointer transition-[color,box-shadow] hover:shadow-md"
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
