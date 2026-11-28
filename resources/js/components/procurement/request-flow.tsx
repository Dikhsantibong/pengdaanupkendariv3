import { router, useForm } from '@inertiajs/react';
import { Paperclip, RotateCcw, Upload } from 'lucide-react';
import { useRef, useState } from 'react';
import InputError from '@/components/input-error';
import { withDownload } from '@/components/procurement/signed-upload-list';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { formatDateTime } from '@/lib/format';

/**
 * The parts a DO and an amendment share now that they run the same way:
 * the PIC of a step (Rendan, Laksdan), Rendan's Nota Dinas, a filed paper,
 * and TL Pengadaan handing it back to Laksdan.
 */

/** Who carries a request on at one step. */
export type RequestPic = {
    id: number | null;
    name: string | null;
    appointed: boolean;
    assigned_by: string | null;
    assigned_at: string | null;
};

/** A user who may be appointed as the PIC of a step. */
export type RequestPicOption = {
    value: number;
    label: string;
    workload?: { planning: number; execution: number; active: number };
};

/** A filed paper. */
export type RequestFileLink = { name: string; url: string };

/**
 * Who carries the request on at a step: the PIC the TL appointed, else the
 * job's own PIC. The TL may appoint another or hand it back until issued.
 */
export function RequestPicCard({
    title,
    fallback,
    pic,
    canAssign,
    options,
    url,
    extra = {},
}: {
    /** "PIC Perencana (Rendan)", "PIC Pelaksana (Laksdan)". */
    title: string;
    /** What the job's own PIC is called: "PIC Perencana pengadaan". */
    fallback: string;
    pic: RequestPic | undefined;
    canAssign: boolean;
    options: RequestPicOption[];
    url: string;
    /** Sent along with the choice (the DO says which step). */
    extra?: Record<string, unknown>;
}) {
    const assignable = canAssign && options.length > 0;
    const form = useForm<{ pic_id: string }>({
        pic_id: pic?.appointed && pic.id !== null ? String(pic.id) : '',
    });

    if (pic === undefined || (!assignable && pic.name === null)) {
        return null;
    }

    const save = (value: string) => {
        form.transform(() => ({
            ...extra,
            pic_id: value === '' ? null : Number(value),
        }));
        form.put(url, { preserveScroll: true });
    };

    return (
        <div className="rounded-md border border-border bg-muted/30 px-3 py-2.5 text-xs">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <p className="font-medium text-muted-foreground">{title}</p>
                    <p className="text-sm font-semibold text-foreground">
                        {pic.name ?? 'Belum ada PIC'}
                    </p>
                    <p className="text-[11px] text-muted-foreground">
                        {pic.appointed
                            ? `Ditunjuk ${pic.assigned_by ?? 'TL'}${pic.assigned_at ? ` · ${formatDateTime(pic.assigned_at)}` : ''}`
                            : fallback}
                    </p>
                </div>
                {assignable && (
                    <Select
                        value={
                            form.data.pic_id === '' ? 'none' : form.data.pic_id
                        }
                        onValueChange={(value) => {
                            const next = value === 'none' ? '' : value;
                            form.setData('pic_id', next);
                            save(next);
                        }}
                        disabled={form.processing}
                    >
                        <SelectTrigger
                            className="h-8 w-60 text-xs"
                            aria-label={`Tunjuk ${title}`}
                        >
                            <SelectValue placeholder="Tunjuk PIC..." />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="none">{fallback}</SelectItem>
                            {options.map((option) => (
                                <SelectItem
                                    key={option.value}
                                    value={String(option.value)}
                                >
                                    {option.label}
                                    {option.workload
                                        ? ` · ${option.workload.active} aktif`
                                        : ''}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                )}
            </div>
            <InputError message={form.errors.pic_id} className="mt-1" />
        </div>
    );
}

/** A paper to file: its name and links once filed, and its upload button. */
export function RequestPaperRow({
    label,
    required = false,
    file,
    uploadUrl,
    extra = {},
    readOnly = false,
}: {
    label: string;
    required?: boolean;
    file: RequestFileLink | null;
    uploadUrl: string;
    /** Sent along with the file (an amendment says which paper). */
    extra?: Record<string, unknown>;
    /** Only shown: no upload button. */
    readOnly?: boolean;
}) {
    const input = useRef<HTMLInputElement>(null);
    const [uploading, setUploading] = useState(false);
    const [error, setError] = useState<string | undefined>();

    return (
        <div className="flex flex-wrap items-center justify-between gap-2 rounded-sm border border-border px-3 py-2 text-sm">
            <div className="min-w-0">
                <p className="font-medium">
                    {label}
                    {required && <span className="text-destructive"> *</span>}
                </p>
                {file ? (
                    <span className="flex flex-wrap items-center gap-x-3 gap-y-1">
                        <a
                            href={file.url}
                            target="_blank"
                            rel="noreferrer"
                            className="inline-flex items-center gap-1 text-xs text-primary hover:underline"
                        >
                            <Paperclip className="size-3" />
                            {file.name}
                        </a>
                        <a
                            href={withDownload(file.url)}
                            className="text-xs text-muted-foreground hover:text-primary hover:underline"
                            title="Unduh berkas unggahan asli"
                        >
                            Unduh
                        </a>
                    </span>
                ) : (
                    <p className="text-xs text-muted-foreground">
                        Belum diunggah
                    </p>
                )}
                <InputError message={error} />
            </div>
            {!readOnly && (
                <>
                    <input
                        ref={input}
                        type="file"
                        accept=".pdf,.jpg,.jpeg,.png"
                        className="sr-only"
                        onChange={(event) => {
                            const chosen = event.target.files?.[0];
                            event.target.value = '';

                            if (!chosen) {
                                return;
                            }

                            router.post(
                                uploadUrl,
                                { ...extra, file: chosen },
                                {
                                    forceFormData: true,
                                    preserveScroll: true,
                                    onStart: () => {
                                        setUploading(true);
                                        setError(undefined);
                                    },
                                    onError: (errors) =>
                                        setError(errors.file ?? errors.kind),
                                    onFinish: () => setUploading(false),
                                },
                            );
                        }}
                    />
                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        disabled={uploading}
                        onClick={() => input.current?.click()}
                    >
                        <Upload className="size-3.5" />
                        {file ? 'Ganti' : 'Unggah'}
                    </Button>
                </>
            )}
        </div>
    );
}

/** Rendan's Nota Dinas: its number and date. */
export function RendanMemoForm({
    id,
    label,
    number,
    date,
    url,
    numberField,
    dateField,
}: {
    id: string;
    /** "Nota Dinas DO", "Nota Dinas Amandemen". */
    label: string;
    number: string | null;
    date: string | null;
    url: string;
    numberField: string;
    dateField: string;
}) {
    const form = useForm<Record<string, string>>({
        [numberField]: number ?? '',
        [dateField]: date ?? '',
    });

    return (
        <form
            className="space-y-3"
            onSubmit={(event) => {
                event.preventDefault();
                form.put(url, { preserveScroll: true });
            }}
        >
            <div className="grid gap-3 md:grid-cols-2">
                <div className="grid gap-1.5">
                    <Label htmlFor={`${id}-memo-number`}>Nomor {label}</Label>
                    <Input
                        id={`${id}-memo-number`}
                        value={form.data[numberField]}
                        onChange={(event) =>
                            form.setData(numberField, event.target.value)
                        }
                    />
                    <InputError message={form.errors[numberField]} />
                </div>
                <div className="grid gap-1.5">
                    <Label htmlFor={`${id}-memo-date`}>Tanggal {label}</Label>
                    <Input
                        id={`${id}-memo-date`}
                        type="date"
                        className="tabular"
                        value={form.data[dateField]}
                        onChange={(event) =>
                            form.setData(dateField, event.target.value)
                        }
                    />
                    <InputError message={form.errors[dateField]} />
                </div>
            </div>
            <Button type="submit" size="sm" disabled={form.processing}>
                Simpan {label}
            </Button>
        </form>
    );
}

/** Why TL Pengadaan handed the request back to Laksdan. */
export function ReturnedToLaksdanNote({ note }: { note: string | null }) {
    if (!note) {
        return null;
    }

    return (
        <p className="flex items-start gap-1.5 rounded-sm border border-destructive/40 bg-destructive/5 p-2.5 text-xs">
            <RotateCcw className="mt-0.5 size-3.5 shrink-0 text-destructive" />
            <span>
                <b>Dikembalikan TL Pengadaan:</b> {note}
            </span>
        </p>
    );
}

/** TL Pengadaan hands the request back to the PIC Pelaksana, with a note. */
export function ReturnToLaksdanForm({ url }: { url: string }) {
    const form = useForm({ note: '' });

    return (
        <form
            className="space-y-2"
            onSubmit={(event) => {
                event.preventDefault();
                form.post(url, {
                    preserveScroll: true,
                    onSuccess: () => form.reset(),
                });
            }}
        >
            <Label htmlFor={`return-${url}`} className="text-xs">
                Kembalikan ke PIC Pelaksana untuk diperbaiki
            </Label>
            <Textarea
                id={`return-${url}`}
                rows={2}
                placeholder="Tuliskan yang harus diperbaiki"
                value={form.data.note}
                onChange={(event) => form.setData('note', event.target.value)}
            />
            <InputError message={form.errors.note} />
            <Button
                type="submit"
                size="sm"
                variant="outline"
                disabled={form.processing || form.data.note.trim() === ''}
            >
                <RotateCcw className="size-3.5" />
                Kembalikan ke PIC Pelaksana
            </Button>
        </form>
    );
}
