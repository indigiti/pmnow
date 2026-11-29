#!/usr/bin/env python3
"""Portable civic archive export and integrity verification, offline only.
Does not copy users, credentials, submissions, logs or unrestricted story text.
Run with writers paused for a consistent point-in-time snapshot.
"""
import argparse, hashlib, json, pathlib, os, sys

def digest(data):
    return hashlib.sha256(data).hexdigest()

def export(source, dest):
    if dest.exists():
        raise ValueError("Destination must not exist")
    # Refuse a destination nested within the runtime or public tree.
    dest = dest.resolve()
    source = source.resolve()
    if source == dest or source in dest.parents or any(p in {"public", "public_html"} for p in dest.parts):
        raise ValueError("Use a separate private destination")
    dest.mkdir(mode=0o700, parents=True)
    records = []
    for collection in ("city-projects", "city-listings", "stories"):
        for file in sorted((source / collection).glob("*.json")):
            if file.is_symlink():
                continue
            row = json.loads(file.read_text(encoding="utf-8"))
            if row.get("status") != "published" or row.get("demo_fixture_suite") or str(row.get("headline", "")).lstrip().startswith("[DEMO]"):
                continue
            allowed = {
                "city-projects": ("id","title","authority","stage","source_url","verified_at","area","deadline","budget","license","lat","lon","updated_at"),
                "city-listings": ("id","kind","title","area","url","starts_at","ends_at","sponsored","updated_at"),
                "stories": ("id","headline","type","published_at","updated_at"),
            }[collection]
            records.append({"collection":collection,"record":{k:row[k] for k in allowed if k in row}})
    data = (json.dumps(records, ensure_ascii=False, indent=2) + "\n").encode("utf-8")
    (dest / "records.json").write_bytes(data)
    (dest / "manifest.json").write_text(json.dumps({"version":1,"records":len(records),"sha256":digest(data)},indent=2)+"\n",encoding="utf-8")
    os.chmod(dest / "records.json",0o600)
    os.chmod(dest / "manifest.json",0o600)
    return len(records)

def verify(dest):
    manifest=json.loads((dest/"manifest.json").read_text(encoding="utf-8"))
    data=(dest/"records.json").read_bytes()
    if manifest["sha256"]!=digest(data) or manifest["records"]!=len(json.loads(data)):
        raise ValueError("Archive integrity check failed")
    return manifest["records"]

if __name__ == "__main__":
    parser=argparse.ArgumentParser()
    sub=parser.add_subparsers(dest="command",required=True)
    p=sub.add_parser("export");p.add_argument("source",type=pathlib.Path);p.add_argument("destination",type=pathlib.Path)
    p=sub.add_parser("verify");p.add_argument("destination",type=pathlib.Path)
    args=parser.parse_args()
    try:
        n=export(args.source,args.destination) if args.command=="export" else verify(args.destination)
        print(f"{args.command}: {n} records")
    except (OSError,ValueError,KeyError) as exc:
        print(str(exc),file=sys.stderr);sys.exit(1)
