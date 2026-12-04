<?php

namespace App\Support;

use App\Enums\CashCardState;
use App\Models\CashCard;
use App\Models\CashCardItem;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Border;
use OpenSpout\Common\Entity\Style\BorderName;
use OpenSpout\Common\Entity\Style\BorderPart;
use OpenSpout\Common\Entity\Style\BorderWidth;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\CellVerticalAlignment;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\AutoFilter;
use OpenSpout\Writer\Common\Entity\Sheet;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Writes cash cards as an Excel table: the Cash Card sheet, one row per card
 * with a total, and the Rincian Pekerjaan sheet, one row per work item.
 */
class CashCardExport
{
    /**
     * The Cash Card sheet's columns: header and width.
     *
     * @var list<array{string, int}>
     */
    private const CARD_COLUMNS = [
        ['NO', 5],
        ['NOMOR', 15],
        ['JUDUL PEKERJAAN', 36],
        ['UL', 18],
        ['UNIT / CENTRAL', 18],
        ['PERIODE', 15],
        ['VOLUME', 10],
        ['SATUAN', 18],
        ['NILAI (Rp)', 18],
        ['STATUS', 22],
        ['PENGUSUL', 22],
        ['TANGGAL DIAJUKAN', 17],
        ['MANAGER UL', 22],
        ['TANGGAL KEPUTUSAN MANAGER', 17],
        ['CATATAN MANAGER', 28],
        ['PIC KEUANGAN', 22],
        ['NOMOR PRK', 18],
        ['DESKRIPSI PRK', 32],
        ['NOMOR COA', 26],
        ['DESKRIPSI COA', 32],
        ['TANGGAL KE TL KEUANGAN', 17],
        ['TL KEUANGAN', 22],
        ['TANGGAL SELESAI', 17],
        ['PENGEMBALIAN TERAKHIR', 40],
    ];

    /**
     * The Rincian Pekerjaan sheet's columns: header and width.
     *
     * @var list<array{string, int}>
     */
    private const ITEM_COLUMNS = [
        ['NO', 5],
        ['NOMOR CASH CARD', 15],
        ['JUDUL PEKERJAAN', 32],
        ['UNIT / CENTRAL', 18],
        ['PERIODE', 15],
        ['URAIAN PEKERJAAN', 40],
        ['VOLUME', 10],
        ['SATUAN', 12],
        ['HARGA SATUAN (Rp)', 18],
        ['JUMLAH (Rp)', 18],
    ];

    /** The column of the card's value, 0-based. */
    private const VALUE_COLUMN = 8;

    /** The column of an item's amount, 0-based. */
    private const AMOUNT_COLUMN = 9;

    /**
     * Write the cards to an .xlsx file at the given path.
     *
     * @param  Collection<int, CashCard>  $cards
     */
    public function write(Collection $cards, string $path): void
    {
        $writer = new Writer(new Options);
        $writer->openToFile($path);

        $this->writeCards($writer, $cards->values());

        $writer->addNewSheetAndMakeItCurrent();
        $this->writeItems($writer, $cards->values());

        $writer->close();
    }

    /**
     * The Cash Card sheet.
     *
     * @param  Collection<int, CashCard>  $cards
     */
    private function writeCards(Writer $writer, Collection $cards): void
    {
        $sheet = $writer->getCurrentSheet();
        $sheet->setName('Cash Card');
        $sheet->setSheetView((new SheetView)->withFreezeRow(2)->withFreezeColumn('D'));
        $this->widths($sheet, self::CARD_COLUMNS);

        $writer->addRow($this->headerRow(self::CARD_COLUMNS));

        foreach ($cards as $index => $card) {
            $hasItems = $card->items->isNotEmpty();

            $writer->addRow($this->dataRow([
                $index + 1,
                $card->number ?? 'Draft',
                $card->title,
                $card->ul_group->label(),
                $card->location,
                $card->periodLabel(),
                $hasItems || $card->volume === null ? null : (float) $card->volume,
                $hasItems ? "Rincian ({$card->items->count()} item)" : $card->unit_of_measure,
                (float) $card->value,
                $card->state->label(),
                $card->proposer->name,
                $this->date($card->submitted_at),
                $card->manager?->name,
                $this->date($card->manager_decided_at),
                $card->manager_note,
                $card->financePic?->name,
                $card->prk_number,
                $card->prk_description,
                $card->coa_code,
                $card->coa_description,
                $this->date($card->finance_submitted_at),
                $card->financeLead()?->name,
                $this->date($card->processed_at),
                $this->returned($card),
            ], amountColumns: [self::VALUE_COLUMN]));
        }

        $writer->addRow($this->totalRow(
            count(self::CARD_COLUMNS),
            self::VALUE_COLUMN,
            "TOTAL ({$cards->count()} cash card)",
            (float) $cards->sum(fn (CashCard $card): float => (float) $card->value),
        ));

        if ($cards->isNotEmpty()) {
            $sheet->setAutoFilter(new AutoFilter(0, 1, count(self::CARD_COLUMNS) - 1, $cards->count() + 1));
        }
    }

    /**
     * The Rincian Pekerjaan sheet: every work item of the cards that have one.
     *
     * @param  Collection<int, CashCard>  $cards
     */
    private function writeItems(Writer $writer, Collection $cards): void
    {
        $sheet = $writer->getCurrentSheet();
        $sheet->setName('Rincian Pekerjaan');
        $sheet->setSheetView((new SheetView)->withFreezeRow(2));
        $this->widths($sheet, self::ITEM_COLUMNS);

        $writer->addRow($this->headerRow(self::ITEM_COLUMNS));

        $number = 0;
        $total = 0.0;

        foreach ($cards as $card) {
            foreach ($card->items->filter(fn (CashCardItem $item): bool => $item->isItem()) as $item) {
                $total += $item->amount();

                $writer->addRow($this->dataRow([
                    ++$number,
                    $card->number ?? 'Draft',
                    $card->title,
                    $card->location,
                    $card->periodLabel(),
                    $item->description,
                    (float) $item->volume,
                    $item->unit,
                    (float) $item->unit_price,
                    $item->amount(),
                ], amountColumns: [self::AMOUNT_COLUMN - 1, self::AMOUNT_COLUMN]));
            }
        }

        $writer->addRow($this->totalRow(
            count(self::ITEM_COLUMNS),
            self::AMOUNT_COLUMN,
            "TOTAL ({$number} item)",
            $total,
        ));

        if ($number > 0) {
            $sheet->setAutoFilter(new AutoFilter(0, 1, count(self::ITEM_COLUMNS) - 1, $number + 1));
        }
    }

    /**
     * Set the widths of a sheet's columns.
     *
     * @param  list<array{string, int}>  $columns
     */
    private function widths(Sheet $sheet, array $columns): void
    {
        foreach ($columns as $index => [, $width]) {
            $sheet->setColumnWidth($width, $index + 1);
        }
    }

    /**
     * The header row: bold, centred, on a navy band.
     *
     * @param  list<array{string, int}>  $columns
     */
    private function headerRow(array $columns): Row
    {
        return new Row(array_map(fn (array $column): Cell => Cell::fromValue($column[0], new Style(
            fontBold: true,
            fontSize: 9,
            fontColor: 'FFFFFF',
            cellAlignment: CellAlignment::CENTER,
            cellVerticalAlignment: CellVerticalAlignment::CENTER,
            shouldWrapText: true,
            border: $this->border(),
            backgroundColor: '1F3864',
        )), $columns), 30);
    }

    /**
     * A data row: amounts in rupiah, numbers to the right, text wrapped.
     *
     * @param  list<string|int|float|null>  $values
     * @param  list<int>  $amountColumns
     */
    private function dataRow(array $values, array $amountColumns): Row
    {
        $cells = [];

        foreach ($values as $index => $value) {
            $isAmount = in_array($index, $amountColumns, true);
            $isNumber = is_int($value) || is_float($value);

            $cells[] = Cell::fromValue($value, new Style(
                fontSize: 9,
                cellAlignment: $index === 0 ? CellAlignment::CENTER : ($isNumber ? CellAlignment::RIGHT : CellAlignment::LEFT),
                cellVerticalAlignment: CellVerticalAlignment::TOP,
                shouldWrapText: true,
                border: $this->border(),
                format: $isAmount ? '#,##0' : ($isNumber && $index !== 0 ? '#,##0.##' : null),
            ));
        }

        return new Row($cells);
    }

    /**
     * The total row: the label right before the summed column.
     */
    private function totalRow(int $columns, int $amountColumn, string $label, float $total): Row
    {
        $cells = [];

        for ($index = 0; $index < $columns; $index++) {
            $value = match (true) {
                $index === $amountColumn - 1 => $label,
                $index === $amountColumn => $total,
                default => null,
            };

            $cells[] = Cell::fromValue($value, new Style(
                fontBold: true,
                fontSize: 9,
                cellAlignment: $index === $amountColumn ? CellAlignment::RIGHT : CellAlignment::LEFT,
                border: $this->border(),
                format: $index === $amountColumn ? '#,##0' : null,
                backgroundColor: 'D9E1F2',
            ));
        }

        return new Row($cells);
    }

    /**
     * The last hand-back, to the pengusul or to the Staf Keuangan: by whom,
     * from which step, when and why.
     */
    private function returned(CashCard $card): ?string
    {
        if ($card->returned_at === null) {
            return null;
        }

        $from = $card->returned_from === null ? null : CashCardState::tryFrom($card->returned_from)?->returnedFromLabel();

        return trim(sprintf(
            'Ke %s oleh %s (%s, %s): %s',
            $card->returnedTo() === 'pengusul' ? 'Pengusul' : 'Staf Keuangan',
            $card->returner->name ?? '-',
            $from ?? '-',
            $this->date($card->returned_at),
            $card->return_note,
        ));
    }

    /**
     * A date and time as written on the sheet.
     */
    private function date(?CarbonInterface $at): ?string
    {
        return $at?->timezone(config('app.timezone'))->format('d/m/Y H:i');
    }

    /**
     * A thin border all round.
     */
    private function border(): Border
    {
        return new Border(
            new BorderPart(BorderName::LEFT, '808080', BorderWidth::THIN),
            new BorderPart(BorderName::RIGHT, '808080', BorderWidth::THIN),
            new BorderPart(BorderName::TOP, '808080', BorderWidth::THIN),
            new BorderPart(BorderName::BOTTOM, '808080', BorderWidth::THIN),
        );
    }
}
