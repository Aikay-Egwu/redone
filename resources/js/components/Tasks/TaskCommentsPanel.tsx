import { router, useForm } from '@inertiajs/react';
import { Paperclip, Send, Trash2, X } from 'lucide-react';
import { useRef, useState } from 'react';
import type { ChangeEvent, FormEvent } from 'react';
import { toast } from 'sonner';
import { formatBytes, formatTimestamp } from '@/lib/collaboration';
import { cn } from '@/lib/utils';
import type { CommentItem, UserSummary } from '@/types/tasks';

interface TaskCommentsPanelProps {
    taskId: number;
    comments: CommentItem[];
    members: UserSummary[];
    currentUserId: number;
    onRefresh: () => void;
}

interface CommentFormData {
    body: string;
    mentioned_user_ids: number[];
    file: File | null;
}

const MENTION_PATTERN = /(?:^|\s)@([A-Za-z0-9 .'_-]{0,30})$/;

/**
 * Discussion tab: a mention-aware composer plus the comment history.
 *
 * Mentions are picked from the task's members: the composer inserts `@Name`
 * and records the ids so the server can notify exactly those teammates.
 */
export default function TaskCommentsPanel({
    taskId,
    comments,
    members,
    currentUserId,
    onRefresh,
}: TaskCommentsPanelProps) {
    const fileInput = useRef<HTMLInputElement>(null);
    const [mentionQuery, setMentionQuery] = useState<string | null>(null);

    const { data, setData, post, processing, reset, errors } =
        useForm<CommentFormData>({
            body: '',
            mentioned_user_ids: [],
            file: null,
        });

    const suggestions =
        mentionQuery === null
            ? []
            : members
                  .filter(
                      (member) =>
                          !data.mentioned_user_ids.includes(member.id) &&
                          member.name
                              .toLowerCase()
                              .includes(mentionQuery.toLowerCase()),
                  )
                  .slice(0, 6);

    const handleBodyChange = (event: ChangeEvent<HTMLTextAreaElement>) => {
        const value = event.target.value;
        setData('body', value);

        const match = MENTION_PATTERN.exec(value);
        setMentionQuery(match ? match[1] : null);
    };

    const pickMention = (member: UserSummary) => {
        const nextBody = data.body.replace(
            /@[A-Za-z0-9 .'_-]{0,30}$/,
            `@${member.name} `,
        );

        setData({
            ...data,
            body: nextBody,
            mentioned_user_ids: [
                ...new Set([...data.mentioned_user_ids, member.id]),
            ],
        });
        setMentionQuery(null);
    };

    const removeMention = (memberId: number) => {
        setData(
            'mentioned_user_ids',
            data.mentioned_user_ids.filter((id) => id !== memberId),
        );
    };

    const handleSubmit = (event: FormEvent) => {
        event.preventDefault();

        if (data.body.trim() === '') {
            return;
        }

        post(`/tasks/${taskId}/comments`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                reset();
                setMentionQuery(null);

                if (fileInput.current) {
                    fileInput.current.value = '';
                }

                onRefresh();
            },
            onError: (formErrors) =>
                toast.error(
                    Object.values(formErrors)[0] ??
                        'Could not post the comment.',
                ),
        });
    };

    const deleteComment = (comment: CommentItem) => {
        router.delete(`/comments/${comment.id}`, {
            preserveScroll: true,
            onSuccess: () => onRefresh(),
            onError: () => toast.error('Could not delete the comment.'),
        });
    };

    return (
        <div className="space-y-4">
            <form
                onSubmit={handleSubmit}
                className="space-y-2 rounded-lg border border-border p-3"
            >
                <div className="relative">
                    <textarea
                        rows={3}
                        value={data.body}
                        onChange={handleBodyChange}
                        placeholder="Write a comment… type @ to mention a teammate"
                        aria-label="New comment"
                        className="w-full resize-none rounded-lg border border-border bg-card px-3 py-2 text-sm outline-none focus:border-ring dark:bg-foreground"
                    />

                    {suggestions.length > 0 && (
                        <ul
                            aria-label="Mention suggestions"
                            className="absolute top-full left-0 z-10 mt-1 w-64 overflow-hidden rounded-lg border border-border bg-card shadow-lg"
                        >
                            {suggestions.map((member) => (
                                <li key={member.id}>
                                    <button
                                        type="button"
                                        onClick={() => pickMention(member)}
                                        className="flex w-full items-center gap-2 px-3 py-2 text-left text-sm hover:bg-muted dark:hover:bg-accent"
                                    >
                                        <span className="flex h-6 w-6 items-center justify-center rounded-full bg-muted text-[11px] font-semibold text-foreground dark:bg-muted-foreground/25">
                                            {member.name.charAt(0)}
                                        </span>
                                        <span className="truncate">
                                            {member.name}
                                        </span>
                                    </button>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>

                {errors.body && (
                    <p className="text-xs text-destructive">{errors.body}</p>
                )}

                {data.mentioned_user_ids.length > 0 && (
                    <div className="flex flex-wrap gap-1.5">
                        {data.mentioned_user_ids.map((id) => {
                            const member = members.find((m) => m.id === id);

                            return (
                                <span
                                    key={id}
                                    className="inline-flex items-center gap-1 rounded-full bg-accent px-2 py-0.5 text-xs text-accent-foreground"
                                >
                                    @{member?.name ?? `user ${id}`}
                                    <button
                                        type="button"
                                        onClick={() => removeMention(id)}
                                        aria-label={`Remove mention of ${member?.name ?? id}`}
                                        className="text-primary hover:underline"
                                    >
                                        <X className="h-3 w-3" />
                                    </button>
                                </span>
                            );
                        })}
                    </div>
                )}

                <div className="flex items-center justify-between gap-2">
                    <label className="inline-flex cursor-pointer items-center gap-1.5 text-xs text-muted-foreground hover:text-foreground">
                        <Paperclip className="h-3.5 w-3.5" />
                        {data.file ? data.file.name : 'Attach a file'}
                        <input
                            ref={fileInput}
                            type="file"
                            className="sr-only"
                            aria-label="Attach a file to the comment"
                            onChange={(event) =>
                                setData('file', event.target.files?.[0] ?? null)
                            }
                        />
                    </label>

                    <div className="flex items-center gap-2">
                        {data.file && (
                            <button
                                type="button"
                                onClick={() => {
                                    setData('file', null);

                                    if (fileInput.current) {
                                        fileInput.current.value = '';
                                    }
                                }}
                                className="text-xs text-muted-foreground hover:text-destructive"
                            >
                                Remove file
                            </button>
                        )}
                        <button
                            type="submit"
                            disabled={processing || data.body.trim() === ''}
                            className="inline-flex items-center gap-1.5 rounded-lg bg-primary px-3 py-1.5 text-xs font-medium text-white hover:bg-primary/90 disabled:opacity-50"
                        >
                            <Send className="h-3.5 w-3.5" />
                            Post comment
                        </button>
                    </div>
                </div>

                {errors.file && (
                    <p className="text-xs text-destructive">{errors.file}</p>
                )}
            </form>

            {comments.length === 0 ? (
                <p className="py-8 text-center text-sm text-muted-foreground">
                    No comments yet. Start the discussion.
                </p>
            ) : (
                <ul className="space-y-3">
                    {comments.map((comment) => (
                        <li
                            key={comment.id}
                            className={cn(
                                'rounded-lg border border-border p-3',
                                comment.parent_id !== null &&
                                    'ml-6 border-l-2 border-l-border',
                            )}
                        >
                            <div className="flex items-start gap-2">
                                <span className="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-muted text-[11px] font-semibold text-foreground dark:bg-muted-foreground/25">
                                    {comment.user.name.charAt(0)}
                                </span>
                                <div className="min-w-0 flex-1">
                                    <div className="flex items-center gap-2">
                                        <span className="truncate text-sm font-medium text-foreground">
                                            {comment.user.name}
                                        </span>
                                        <span className="shrink-0 text-[11px] text-muted-foreground">
                                            {formatTimestamp(
                                                comment.created_at,
                                            )}
                                        </span>
                                        {comment.user.id === currentUserId && (
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    deleteComment(comment)
                                                }
                                                aria-label="Delete comment"
                                                className="ml-auto rounded p-1 text-muted-foreground hover:bg-muted hover:text-destructive dark:hover:bg-accent"
                                            >
                                                <Trash2 className="h-3.5 w-3.5" />
                                            </button>
                                        )}
                                    </div>

                                    <p className="mt-1 text-sm break-words whitespace-pre-wrap text-foreground">
                                        {comment.body}
                                    </p>

                                    {comment.mentioned_users.length > 0 && (
                                        <p className="mt-1 flex flex-wrap gap-1.5">
                                            {comment.mentioned_users.map(
                                                (member) => (
                                                    <span
                                                        key={member.id}
                                                        className="rounded-full bg-accent px-2 py-0.5 text-[11px] text-accent-foreground"
                                                    >
                                                        @{member.name}
                                                    </span>
                                                ),
                                            )}
                                        </p>
                                    )}

                                    {comment.attachments.length > 0 && (
                                        <ul className="mt-2 space-y-1">
                                            {comment.attachments.map(
                                                (attachment) => (
                                                    <li key={attachment.id}>
                                                        <a
                                                            href={
                                                                attachment.download_url
                                                            }
                                                            className="inline-flex items-center gap-1.5 text-xs text-primary hover:underline"
                                                        >
                                                            <Paperclip className="h-3 w-3" />
                                                            {attachment.name}
                                                            <span className="text-muted-foreground">
                                                                (
                                                                {formatBytes(
                                                                    attachment.size,
                                                                )}
                                                                )
                                                            </span>
                                                        </a>
                                                    </li>
                                                ),
                                            )}
                                        </ul>
                                    )}
                                </div>
                            </div>
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}
