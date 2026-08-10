"""
Split IPOS JAN 2026.xlsx per tanggal.
Output: Kelengkapan Data/IPOS/IPOS JAN 2026/<tanggal>.xlsx
"""
import os
import openpyxl
from openpyxl.styles import Font, PatternFill, Alignment, Border, Side
from collections import defaultdict
from datetime import datetime

SRC = r'd:\MitraSubur\Kelengkapan Data\IPOS\IPOS JAN 2026.xlsx'
OUT_DIR = r'd:\MitraSubur\Kelengkapan Data\IPOS\IPOS JAN 2026'

os.makedirs(OUT_DIR, exist_ok=True)

print("Membaca file sumber...")
wb_src = openpyxl.load_workbook(SRC, read_only=True, data_only=True)
ws_src = wb_src.active

# Baca header
header = [cell for cell in next(ws_src.iter_rows(min_row=1, max_row=1, values_only=True))]

# Kelompokkan baris per tanggal
data_by_date = defaultdict(list)
total_rows = 0
for row in ws_src.iter_rows(min_row=2, values_only=True):
    tanggal_val = row[1]  # kolom TANGGAL (index 1)
    if tanggal_val is None:
        continue
    # Normalisasi tanggal
    if isinstance(tanggal_val, datetime):
        tgl = tanggal_val.date()
    else:
        # Parse string seperti '2026-01-01 08:02:32'
        try:
            tgl = datetime.strptime(str(tanggal_val)[:10], '%Y-%m-%d').date()
        except Exception:
            continue
    data_by_date[tgl].append(row)
    total_rows += 1

wb_src.close()
print(f"Total baris data: {total_rows}")
print(f"Jumlah hari unik: {len(data_by_date)}")

# --- Style helpers ---
HEADER_FILL = PatternFill("solid", fgColor="1F3864")   # biru tua
HEADER_FONT = Font(bold=True, color="FFFFFF", size=10)
HEADER_ALIGN = Alignment(horizontal="center", vertical="center", wrap_text=True)
CELL_ALIGN   = Alignment(vertical="center")

thin = Side(style='thin', color="BFBFBF")
BORDER = Border(left=thin, right=thin, top=thin, bottom=thin)

COL_WIDTHS = [24, 22, 8, 20, 24, 14, 14, 16, 10, 14, 10, 16]

def write_file(date_obj, rows):
    wb = openpyxl.Workbook()
    ws = wb.active
    date_str = date_obj.strftime('%Y-%m-%d')
    ws.title = date_str

    # Tulis header
    ws.append(header)
    for col_idx, cell in enumerate(ws[1], start=1):
        cell.fill   = HEADER_FILL
        cell.font   = HEADER_FONT
        cell.alignment = HEADER_ALIGN
        cell.border = BORDER
        if col_idx <= len(COL_WIDTHS):
            ws.column_dimensions[cell.column_letter].width = COL_WIDTHS[col_idx - 1]

    ws.row_dimensions[1].height = 30

    # Tulis data
    for row_data in rows:
        ws.append(list(row_data))
        row_num = ws.max_row
        for cell in ws[row_num]:
            cell.border = BORDER
            cell.alignment = CELL_ALIGN

    # Freeze header
    ws.freeze_panes = 'A2'

    # Auto filter
    ws.auto_filter.ref = ws.dimensions

    out_path = os.path.join(OUT_DIR, f"IPOS {date_str}.xlsx")
    wb.save(out_path)
    return out_path

# Tulis satu file per tanggal
sorted_dates = sorted(data_by_date.keys())
for i, tgl in enumerate(sorted_dates, 1):
    rows = data_by_date[tgl]
    path = write_file(tgl, rows)
    print(f"[{i:02d}/{len(sorted_dates)}] {tgl} - {len(rows):,} baris -> {os.path.basename(path)}")

print(f"\nSelesai! {len(sorted_dates)} file tersimpan di:\n   {OUT_DIR}")
