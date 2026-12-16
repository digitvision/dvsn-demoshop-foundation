# counts the arguments of one method over the fixtures and shows what comes before and after each call
# usage: python3 -I argumente-zaehlen.py <folder with the fixture files> <method>
import re, glob, sys, collections
root, meth = sys.argv[1], sys.argv[2]
out = collections.Counter()
for f in sorted(glob.glob(root + '/*.php')):
    src = open(f, encoding='utf-8').read()
    for m in re.finditer(r"\$(?:baseService|orderService|variantService)\s*->\s*" + meth + r"\(", src):
        i = m.end(); depth = 1; j = i
        while depth and j < len(src):
            c = src[j]
            if c in '([': depth += 1
            elif c in ')]': depth -= 1
            j += 1
        args = src[i:j-1]
        # count top-level args
        d=0; n=1 if args.strip() else 0
        for c in args:
            if c in '([{': d+=1
            elif c in ')]}': d-=1
            elif c==',' and d==0: n+=1
        if args.rstrip().endswith(','): n-=1
        pre = src[max(0,m.start()-60):m.start()].split('\n')[-1].strip()
        post = src[j:j+25].split('\n')[0]
        out[(n, pre[-40:], post[:25])] += 1
for k,v in sorted(out.items(), key=lambda x:-x[1])[:25]:
    print(v, 'args=%d'%k[0], '| before:', k[1], '| after:', k[2])
