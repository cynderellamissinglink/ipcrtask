import zipfile, os, xml.etree.ElementTree as ET

p = os.path.join(os.path.dirname(__file__), 'app2026', 'TEMPLATE', 'IPCR TEMPLATE.xlsx')
print('exists', os.path.exists(p))

if os.path.exists(p):
    with zipfile.ZipFile(p) as z:
        names = z.namelist()
        print('FILES', names[:25])
        sheet_names = [n for n in names if n.startswith('xl/worksheets/')]
        print('SHEETS', sheet_names)
        for name in sheet_names:
            print('SHEET', name)
            sheet = ET.fromstring(z.read(name))
            rows = sheet.findall('.//{*}row')
            print('ROWS', len(rows))
            for row in rows[:20]:
                vals = []
                for c in row.findall('{*}c'):
                    t = c.get('t')
                    if t == 'inlineStr':
                        is_ = c.find('{*}is')
                        txt = ''.join(v.text or '' for v in is_.iter('{*}t')) if is_ is not None else ''
                        vals.append(txt)
                    else:
                        v = c.find('{*}v')
                        vals.append(v.text if v is not None else '')
                print(vals)
            break
