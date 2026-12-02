# Region V boundaries

`region5-provinces.geojson` (6 provinces) and `region5-municipalities.geojson` (114 municipalities and cities)
are simplified to 1% of the vertices, WGS84, keyed by PSGC code (3Q 2026).

- Boundaries: National Mapping and Resource Information Authority (NAMRIA) and Philippine Statistics Authority (PSA),
  published by OCHA as the Philippines subnational administrative boundaries (COD-AB),
  <https://data.humdata.org/dataset/cod-ab-phl>, licensed CC BY-IGO
  (<http://creativecommons.org/licenses/by/3.0/igo/legalcode>). Credit NAMRIA and PSA if you republish them.
- Prepared by: <https://github.com/faeldon/philippines-json-maps> (MIT), `latest/geojson/regions/medres/provdists-region-500000000.0.01.json`
  and `latest/geojson/provdists/medres/municities-provdist-<province code>.0.01.json` for the six provinces.
  The municipality files were merged and given a `province_name` property from the province file.

Official names write cities as "City of Naga"; the masterlist writes "Naga City". The map accepts both.
