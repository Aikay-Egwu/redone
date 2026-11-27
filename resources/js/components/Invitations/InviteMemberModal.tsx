import { useForm } from '@inertiajs/react';
import { MailPlus, X } from 'lucide-react';
import { FormEvent } from 'react';

interface InviteMemberModalProps {
    open: boolean;
    invitableType: 'organisation' | 'project' | 'team';
    invitableId: number;
    targetName: string;
    onClose: () => void;
}

/**
 * Small modal that posts a polymorphic invitation to `invitations.store`.
 *
 * The file is named after the default export so imports read naturally.
 */
export default function InviteMemberModal({
    open,
    invitableType,
    invitableId,
    targetName,
    onClose,
}: InviteMemberModalProps) {
    const { data, setData, post, processing, reset, errors } = useForm({
        invitable_type: invitableType,
        invitable_id: invitableId,
        email: '',
        role: 'member',
    });

    if (!open) return null;

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();
        post('/invitations', {
            preserveScroll: true,
            onSuccess: () => {
                reset('email');
                onClose();
            },
        });
    };

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4 backdrop-blur-[1px]">
            <div className="w-full max-w-md rounded-xl border border-border bg-card p-5 shadow-xl">
                <div className="mb-4 flex items-center justify-between">
                    <div className="flex items-center gap-2">
                        <MailPlus className="h-4 w-4 text-muted-foreground" />
                        <h3 className="text-base font-semibold text-foreground">
                            Invite to {targetName}
                        </h3>
                    </div>
                    <button
                        type="button"
                        onClick={onClose}
                        className="rounded-lg p-1 text-muted-foreground hover:bg-muted dark:hover:bg-accent"
                    >
                        <X className="h-4 w-4" />
                    </button>
                </div>

                <form onSubmit={handleSubmit} className="space-y-4">
                    <div>
                        <label className="mb-1 block text-xs font-medium text-foreground">
                            Email Address
                        </label>
                        <input
                            type="email"
                            required
                            value={data.email}
                            onChange={(e) => setData('email', e.target.value)}
                            placeholder="colleague@company.com"
                            className="w-full rounded-lg border border-border bg-card px-3 py-2 text-sm dark:bg-foreground"
                        />
                        {errors.email && (
                            <p className="mt-1 text-xs text-destructive">
                                {errors.email}
                            </p>
                        )}
                    </div>

                    <div>
                        <label className="mb-1 block text-xs font-medium text-foreground">
                            Role
                        </label>
                        <select
                            value={data.role}
                            onChange={(e) => setData('role', e.target.value)}
                            className="w-full rounded-lg border border-border bg-card px-3 py-2 text-sm dark:bg-foreground"
                        >
                            <option value="member">Member</option>
                            <option value="lead">Lead</option>
                            <option value="admin">Admin</option>
                            <option value="viewer">Viewer</option>
                        </select>
                    </div>

                    <div className="flex justify-end gap-2 pt-2">
                        <button
                            type="button"
                            onClick={onClose}
                            className="rounded-lg border border-border px-3.5 py-2 text-xs font-medium text-foreground"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            disabled={processing}
                            className="rounded-lg bg-primary px-4 py-2 text-xs font-medium text-white hover:bg-primary/90 disabled:opacity-50"
                        >
                            Send Invitation
                        </button>
                    </div>
                </form>
            </div>
        </div>
    );
}
