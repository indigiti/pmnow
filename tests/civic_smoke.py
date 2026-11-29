from engine.intelligence.civic import extract_links
assert extract_links("https://example.org/",'<a href="/doc">Document</a><a href="https://elsewhere.org/">External</a>') == [{"title":"Document","url":"https://example.org/doc"}]
print("Civic discovery smoke PASS")
