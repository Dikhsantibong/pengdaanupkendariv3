export type ConfirmVariant = 'destructive' | 'default';

export type ConfirmOptions = {
    title: string;
    description: string;
    confirmLabel?: string;
    cancelLabel?: string;
    variant?: ConfirmVariant;
    eyebrow?: string;
};

export type ResolvedConfirmOptions = {
    title: string;
    description: string;
    confirmLabel: string;
    cancelLabel: string;
    variant: ConfirmVariant;
    eyebrow: string;
};

export type ConfirmSnapshot = {
    open: boolean;
    options: ResolvedConfirmOptions;
};

type QueueEntry = {
    options: ResolvedConfirmOptions;
    resolve: (confirmed: boolean) => void;
};

const DEFAULT_OPTIONS: ResolvedConfirmOptions = {
    title: 'Konfirmasi Tindakan',
    description: 'Pastikan Anda ingin melanjutkan tindakan ini.',
    confirmLabel: 'Lanjutkan',
    cancelLabel: 'Batal',
    variant: 'default',
    eyebrow: 'Konfirmasi',
};

function resolveOptions(options: ConfirmOptions): ResolvedConfirmOptions {
    const variant: ConfirmVariant = options.variant ?? 'default';
    const isDestructive = variant === 'destructive';

    return {
        title: options.title,
        description: options.description,
        confirmLabel:
            options.confirmLabel ??
            (isDestructive ? 'Ya, Lanjutkan' : 'Lanjutkan'),
        cancelLabel: options.cancelLabel ?? 'Batal',
        variant,
        eyebrow:
            options.eyebrow ??
            (isDestructive ? 'Konfirmasi Tindakan' : 'Konfirmasi'),
    };
}

export function createConfirmStore() {
    const listeners = new Set<() => void>();
    const queue: QueueEntry[] = [];

    let snapshot: ConfirmSnapshot = {
        open: false,
        options: DEFAULT_OPTIONS,
    };

    const emit = (): void => {
        for (const listener of listeners) {
            listener();
        }
    };

    const confirm = (options: ConfirmOptions): Promise<boolean> => {
        if (listeners.size === 0) {
            return Promise.resolve(false);
        }

        const resolved = resolveOptions(options);

        return new Promise<boolean>((resolve) => {
            const wasEmpty = queue.length === 0;

            queue.push({ options: resolved, resolve });

            if (wasEmpty) {
                snapshot = {
                    open: true,
                    options: resolved,
                };
                emit();
            }
        });
    };

    const respond = (confirmed: boolean): void => {
        const current = queue.shift();

        if (!current) {
            if (snapshot.open) {
                snapshot = {
                    open: false,
                    options: snapshot.options,
                };
                emit();
            }

            return;
        }

        current.resolve(confirmed);

        const next = queue[0];

        if (next) {
            snapshot = {
                open: true,
                options: next.options,
            };
        } else {
            snapshot = {
                open: false,
                options: snapshot.options,
            };
        }

        emit();
    };

    const subscribe = (listener: () => void): (() => void) => {
        listeners.add(listener);

        return () => {
            listeners.delete(listener);

            if (listeners.size === 0 && queue.length > 0) {
                while (queue.length > 0) {
                    const entry = queue.shift();

                    if (entry) {
                        entry.resolve(false);
                    }
                }

                snapshot = {
                    open: false,
                    options: snapshot.options,
                };
            }
        };
    };

    const getSnapshot = (): ConfirmSnapshot => {
        return snapshot;
    };

    return {
        confirm,
        respond,
        subscribe,
        getSnapshot,
    };
}

export const confirmStore = createConfirmStore();

export function confirmAction(options: ConfirmOptions): Promise<boolean> {
    return confirmStore.confirm(options);
}
