import { router } from '@inertiajs/react';
import { Download, Paperclip, Trash2, Upload } from 'lucide-react';
import { useRef, useState } from 'react';
import { toast } from 'sonner';
import { formatBytes, formatTimestamp } from '@/lib/collaboration';
import type { TaskAttachmentItem } from '@/types/tasks';

interface TaskFilesPanelProps {
    taskId: number;
    attachments: TaskAttachmentItem[];
    currentUserId: number;
    onRefresh: () => void;
}

/**
 * Files tab: upload specs and screenshots, then download them through their
 * signed URLs.
 */
export default function TaskFilesPanel({
    taskId,
    attachments,
    currentUserId,
    onRefresh,
}: TaskFilesPanelProps) {
    const fileInput = useRef<HTMLInputElement>(null);
    const [file, setFile] = useState<File | null>(null);
    const [uploading, setUploading] = useState(false);

    const upload = () => {
        if (file === null) {
            return;
        }

        router.post(
            `/tasks/${taskId}/attachments`,
            { file },
            {
                forceFormData: true,
                preserveScroll: true,
                onStart: () => setUploading(true),
                onFinish: () => setUploading(false),
                onSuccess: () => {
                    setFile(null);
                    onRefresh();
                },
                onError: (errors) =>
                    toast.error(Object.values(errors)[0] ?? 'Upload failed.'),
            },
        );
    };

    const remove = (attachment: TaskAttachmentItem) => {
        router.delete(`/attachments/${attachment.id}`, {
            preserveScroll: true,
            onSuccess: () => onRefresh(),
            onError: () => toast.error('Could not remove the file.'),
        });
    };

    return (
        <div className="space-y-4">
            <div className="rounded-lg border border-dashed border-border p-3">
                <div className="flex flex-wrap items-center gap-2">
                    <label className="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-border px-3 py-1.5 text-xs font-medium text-foreground hover:bg-muted dark:hover:bg-accent">
                        <Paperclip className="h-3.5 w-3.5" />
                        {file ? file.name : 'Choose a file'}
                        <input
                            ref={fileInput}
                            type="file"
                            className="sr-only"
                            aria-label="Choose a file to attach"
                            onChange={(event) =>
                                setFile(event.target.files?.[0] ?? null)
                            }
                        />
                    </label>

                    <button
                        type="button"
                        onClick={upload}
                        disabled={file === null || uploading}
                        className="inline-flex items-center gap-1.5 rounded-lg bg-primary px-3 py-1.5 text-xs font-medium text-white hover:bg-primary/90 disabled:opacity-50"
                    >
                        <Upload className="h-3.5 w-3.5" />
                        {uploading ? 'Uploading…' : 'Upload'}
                    </button>

                    <span className="text-[11px] text-muted-foreground">
                        Max 10 MB — images, PDFs, docs and archives
                    </span>
                </div>
            </div>

            {attachments.length === 0 ? (
                <p className="py-8 text-center text-sm text-muted-foreground">
                    No files attached yet.
                </p>
            ) : (
                <ul className="divide-y divide-border rounded-lg border border-border">
                    {attachments.map((attachment) => (
                        <li
                            key={attachment.id}
                            className="flex items-center gap-3 px-3 py-2.5"
                        >
                            <Paperclip className="h-4 w-4 shrink-0 text-muted-foreground" />
                            <div className="min-w-0 flex-1">
                                <p className="truncate text-sm font-medium text-foreground">
                                    {attachment.name}
                                </p>
                                <p className="text-[11px] text-muted-foreground">
                                    {formatBytes(attachment.size)} ·{' '}
                                    {attachment.user.name} ·{' '}
                                    {formatTimestamp(attachment.created_at)}
                                </p>
                            </div>

                            <a
                                href={attachment.download_url}
                                aria-label={`Download ${attachment.name}`}
                                className="rounded p-1.5 text-muted-foreground hover:bg-muted hover:text-foreground dark:hover:bg-accent"
                            >
                                <Download className="h-4 w-4" />
                            </a>

                            {attachment.user.id === currentUserId && (
                                <button
                                    type="button"
                                    onClick={() => remove(attachment)}
                                    aria-label={`Delete ${attachment.name}`}
                                    className="rounded p-1.5 text-muted-foreground hover:bg-muted hover:text-destructive dark:hover:bg-accent"
                                >
                                    <Trash2 className="h-4 w-4" />
                                </button>
                            )}
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}
