import importlib.util, pathlib, tempfile, json
spec=importlib.util.spec_from_file_location("archive","tools/city-archive.py")
m=importlib.util.module_from_spec(spec);spec.loader.exec_module(m)
with tempfile.TemporaryDirectory() as t:
    root=pathlib.Path(t);source=root/"data";(source/"stories").mkdir(parents=True)
    (source/"stories"/"one.json").write_text(json.dumps({"id":"1","status":"published","headline":"Report","body":"Private original body"}))
    (source/"stories"/"two.json").write_text(json.dumps({"id":"2","status":"draft","headline":"Draft"}))
    dest=root/"archive"
    assert m.export(source,dest)==1 and m.verify(dest)==1
    assert "Private original body" not in (dest/"records.json").read_text()
    (dest/"records.json").write_text("[]")
    try:
        m.verify(dest)
        raise AssertionError("Tampering not detected")
    except ValueError:
        pass
print("City archive smoke PASS")
