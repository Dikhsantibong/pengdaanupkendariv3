import { AlertTriangle, CircleHelp } from 'lucide-react';
import { useSyncExternalStore } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { confirmAction, confirmStore } from '@/lib/confirm-store';
import type { ConfirmOptions, ConfirmVariant } from '@/lib/confirm-store';

export { confirmAction };
export type { ConfirmOptions, ConfirmVariant };

export function ConfirmDialogHost() {
    const snapshot = useSyncExternalStore(
        confirmStore.subscribe,
        confirmStore.getSnapshot,
        confirmStore.getSnapshot,
    );
    const { open, options } = snapshot;
    const isDestructive = options.variant === 'destructive';

    return (
        <Dialog
            open={open}
            onOpenChange={(nextOpen) => {
                if (!nextOpen) {
                    confirmStore.respond(false);
                }
            }}
        >
            <DialogContent className="gap-0 overflow-hidden rounded-md border border-border bg-card p-0 shadow-md sm:max-w-[440px]">
                <div
                    className={
                        isDestructive
                            ? 'h-0.5 w-full bg-destructive'
                            : 'h-0.5 w-full bg-primary'
                    }
                />

                <div className="p-5">
                    <div className="flex items-start gap-3.5">
                        <span
                            className={
                                isDestructive
                                    ? 'flex size-9 shrink-0 items-center justify-center rounded-md border border-destructive/20 bg-destructive/10 text-destructive'
                                    : 'flex size-9 shrink-0 items-center justify-center rounded-md border border-primary/20 bg-primary/10 text-primary'
                            }
                        >
                            {isDestructive ? (
                                <AlertTriangle className="size-4" />
                            ) : (
                                <CircleHelp className="size-4" />
                            )}
                        </span>

                        <DialogHeader className="min-w-0 flex-1 space-y-1.5 pr-6 text-left">
                            <p className="section-label">{options.eyebrow}</p>
                            <DialogTitle className="text-base leading-snug font-semibold text-foreground">
                                {options.title}
                            </DialogTitle>
                            <DialogDescription className="text-sm leading-relaxed text-muted-foreground">
                                {options.description}
                            </DialogDescription>
                        </DialogHeader>
                    </div>
                </div>

                <DialogFooter className="border-t border-border bg-muted/35 px-5 py-3">
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        autoFocus={isDestructive}
                        onClick={() => confirmStore.respond(false)}
                    >
                        {options.cancelLabel}
                    </Button>
                    <Button
                        type="button"
                        variant={isDestructive ? 'destructive' : 'default'}
                        size="sm"
                        autoFocus={!isDestructive}
                        onClick={() => confirmStore.respond(true)}
                    >
                        {options.confirmLabel}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
