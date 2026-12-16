# counts the calls of the demo shop fixtures to the three services of the foundation
# usage: python3 -I aufrufe-zaehlen.py <folder with the fixture files>
import re, glob, collections, sys
root = sys.argv[1]
counts = collections.Counter(); files_per = collections.defaultdict(set)
for f in sorted(glob.glob(root + '/*.php')):
    src = open(f, encoding='utf-8').read()
    for v, s in (('baseService','BaseService'),('variantService','VariantService'),('orderService','OrderService')):
        for m in re.finditer(r"\$" + v + r"\s*->\s*(\w+)\(", src):
            counts[(s, m.group(1))] += 1
            files_per[(s, m.group(1))].add(f.split('/')[-1].replace('-fixture.php',''))
for k in sorted(counts, key=lambda k: (k[0], -len(files_per[k]))):
    fl = sorted(files_per[k])
    print(f"{k[0]}::{k[1]}  calls={counts[k]}  files={len(fl)}  {', '.join(fl) if len(fl) < 12 else ''}")
