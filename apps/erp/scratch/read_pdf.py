import pypdf, sys, os

os.environ['PYTHONIOENCODING'] = 'utf-8'

reader = pypdf.PdfReader(r'Kelengkapan Data/Perbaikan/Daftar_Revisi_dan_Spesifikasi_Kebutuhan_Sistem.pdf')
print(f'Total halaman: {len(reader.pages)}\n')
for i, page in enumerate(reader.pages):
    print(f'=== HALAMAN {i+1} ===')
    text = page.extract_text()
    if text:
        print(text)
    print()
