import { router } from '@inertiajs/react';
import { useState } from 'react';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

interface DeleteProjectDialogProps {
    open: boolean;
    project: { id: number; name: string } | null;
    onClose: () => void;
}

export default function DeleteProjectDialog({
    open,
    project,
    onClose,
}: Readonly<DeleteProjectDialogProps>) {
    const [processing, setProcessing] = useState(false);

    const confirm = () => {
        if (!project) return;

        setProcessing(true);

        router.delete(`/projects/${project.id}`, {
            preserveScroll: true,
            onSuccess: () => onClose(),
            onFinish: () => setProcessing(false),
        });
    };

    return (
        <Dialog
            open={open}
            onOpenChange={(next) => {
                if (!next) onClose();
            }}
        >
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Delete project</DialogTitle>
                    <DialogDescription>
                        {project
                            ? `"${project.name}" and its teams and invitations will be removed. Tasks are kept and become personal.`
                            : 'This project will be removed.'}
                    </DialogDescription>
                </DialogHeader>

                <DialogFooter>
                    <button
                        type="button"
                        onClick={onClose}
                        className="rounded-lg border border-border px-3.5 py-2 text-xs font-medium text-foreground hover:bg-muted dark:hover:bg-accent"
                    >
                        Cancel
                    </button>
                    <button
                        type="button"
                        onClick={confirm}
                        disabled={processing || project === null}
                        className="rounded-lg bg-destructive px-4 py-2 text-xs font-medium text-white hover:bg-destructive/90 disabled:opacity-50"
                    >
                        Delete project
                    </button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
