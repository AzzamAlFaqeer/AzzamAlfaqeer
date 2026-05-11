# Project File Audit Report

- Generated: 2026-04-20 19:49:34
- Root: `C:\xamppnew\htdocs\car_detailing_system`
- Scanned files: 910
- Empty files: 12
- Suspicious/encoded files: 184
- Temp/backup-like files: 10
- Orphan candidates: 329
- Duplicate groups: 11

## 1) Empty Files

| Path | Size | Reason | Recommendation |
| --- | --- | --- | --- |
| storage/sessions/sess_1sarv3ilapsd5nm9htrds9rheb | 0 bytes | 0 bytes | delete |
| storage/sessions/sess_95bfg7k0uji4an76aup0nn8gni | 0 bytes | 0 bytes | delete |
| storage/sessions/sess_b9p5g4otg6hhrvcjfokseoghkn | 0 bytes | 0 bytes | delete |
| storage/sessions/sess_c7moenem42tfa5rqgb9552a2v5 | 0 bytes | 0 bytes | delete |
| storage/sessions/sess_clig1aq7cobn7r6k529cnu7pih | 0 bytes | 0 bytes | delete |
| storage/sessions/sess_lrsejqetknnkfh7qqf661rqrga | 0 bytes | 0 bytes | delete |
| storage/sessions/sess_n72o6rnl76jgv884aem79oha9m | 0 bytes | 0 bytes | delete |
| storage/sessions/sess_p5gqfgc868mlr97nuqvp06bjks | 0 bytes | 0 bytes | delete |
| storage/sessions/sess_scdd03soa21om7ac17ndl3c0eg | 0 bytes | 0 bytes | delete |
| storage/sessions/sess_u6mbjb8c250uoojiue8qjjrgcc | 0 bytes | 0 bytes | delete |
| storage/sessions/sess_u8g2mauhd18sljbks4okmlvu5i | 0 bytes | 0 bytes | delete |
| storage/_archived/2026-04-14/temp_tenants.html | 0 bytes | 0 bytes | delete |

## 2) Suspicious / Encoded / Possibly Encrypted Files

| Path | Size | Heuristic type | Reason | Recommendation |
| --- | --- | --- | --- | --- |
| docs/accounting_execution_roadmap.md | 4793 bytes | low printable ASCII ratio with heavy non-ASCII content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| docs/accounting_system_assessment_and_gap_analysis.md | 17719 bytes | low printable ASCII ratio with heavy non-ASCII content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| docs/audit_enforcement_closure.md | 3339 bytes | low printable ASCII ratio with heavy non-ASCII content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| docs/encoding_repair_plan.md | 3903 bytes | low printable ASCII ratio with heavy non-ASCII content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| docs/repair_progress_2026-04-19.md | 1587 bytes | low printable ASCII ratio with heavy non-ASCII content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| docs/system_assessment_and_repair_plan.md | 13796 bytes | low printable ASCII ratio with heavy non-ASCII content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| docs/user_action_audit_plan.md | 15138 bytes | low printable ASCII ratio with heavy non-ASCII content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| docs/user_audit_execution_checklist.md | 10432 bytes | low printable ASCII ratio with heavy non-ASCII content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| README.md | 8279 bytes | low printable ASCII ratio with heavy non-ASCII content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| scripts/.tmp_sessions/sess_3nmrt688but85mb31kagne8qgf | 187 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| scripts/.tmp_sessions/sess_fklv95nfb60kknbdj476a4o339 | 208 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| scripts/test_postgres_import.ps1 | 1702 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/backups/legacy_mysql/backup-20260405-230124-manual.tar.gz | 812371 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/backups/legacy_mysql/backup-20260405-230921-manual.tar.gz | 812372 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/backups/legacy_mysql/backup-20260405-231230-manual.tar.gz | 812372 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/backups/legacy_mysql/backup-20260405-232402-manual.tar.gz | 812371 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/backups/legacy_mysql/backup-20260405-232414-manual.tar.gz | 812371 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/backups/legacy_mysql/backup-20260405-233457-manual.tar.gz | 813248 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/backups/legacy_mysql/backup-20260407-231044-manual.tar.gz | 26619 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/cache/05a505ae2239b3f2a2f574c9d7197041836b8582.cache.php | 4392 bytes | PHP extension without readable PHP markers | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/cache/2b8021d402c78e3fde52d147e77b218639f43b01.cache.php | 4283 bytes | PHP extension without readable PHP markers | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/cache/9d415e643dc29b55ee0353c2278b4a86c8a9f078.cache.php | 4890 bytes | PHP extension without readable PHP markers | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/cache/a204742ec0ae41786718c2c97e2d2739dfdcb89d.cache.php | 4685 bytes | PHP extension without readable PHP markers | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/cache/a552443474d5e12840c7d623f14f240ae86fbae2.cache.php | 2740 bytes | PHP extension without readable PHP markers | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/cache/df25ff35147e59197808ec8f4c1ab7839504cdf5.cache.php | 4689 bytes | PHP extension without readable PHP markers | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_04ahjh5lsk4nt56fu2n68msv03 | 78 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_070nj2f53jve1mrdie9mni3pqm | 178 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_0kbfgjgk0prh8gp3svtctr7l52 | 178 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_1et4ecov9g27makubkjtc43ick | 146 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_1j594uteafa07mqmi14fsn7rvn | 187 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_1sarv3ilapsd5nm9htrds9rheb | 0 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_2573703djvq13hvutug1tmg1qo | 187 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_2e16h4h91rorcs2fhv7282uv01 | 229 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_3r73vqfu27ad71oe4lqi6vbsci | 229 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_4elcqdtujsgslpdindkcmplj4t | 178 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_5af08butvrerk4ro39b0r4o352 | 229 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_6cf7vrev5tagq7sksvch9ndjb6 | 187 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_6mskp8co9cftq1ml7a1hqf7epr | 178 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_702kfju3juje7rddokuoe08147 | 187 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_70bq5j3mf0ueptnb1kn23eullu | 178 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_76qtbmusrbcn4m0bqjvdir3vql | 173 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_7fd5gj7vbacqbem7oih1kndh4a | 229 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_9033i92endvp8dtkpomvmka4pu | 178 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_92vbj996kjgvvqll3igi2fk87v | 229 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_95bfg7k0uji4an76aup0nn8gni | 0 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_ac807mbvbssvil3jqi31pt1ce9 | 187 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_ajd3iqdc4h1kk9j6jh4lchfis3 | 173 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_b9p5g4otg6hhrvcjfokseoghkn | 0 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_bh3qub7gd2591vn2bav1f2cu5u | 178 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_biac5k3a2l1e36kj902dv8nub4 | 187 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_c7moenem42tfa5rqgb9552a2v5 | 0 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_cksftkbnd17proa37d9krbi1kb | 187 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_clig1aq7cobn7r6k529cnu7pih | 0 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_clq2tep44v058odd3ng49hnsnv | 173 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_cstl2qcm9ievo8djs9i0s83jag | 178 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_dtrrlmq6t2voibsativvlnigu5 | 216 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_e95ac485kl09keg9fj77nfdc5i | 187 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_emea3lipa89sdrcfpdlj9rd8fk | 146 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_ev7quht4mdjl6u6c9sge62r9du | 187 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_f6eug7odjme64k0csb96ivqi1v | 280 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_f9h6svc3g2knfojbf4ho9nbbm4 | 173 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_fcubg4ar7jho6ncrq2p4lf3fb7 | 178 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_g24k8iaqhgc8mj13ca0br922mg | 229 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_h6s1n4bhagmp80319ugtr12d2h | 229 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_h89utrj2kg6f82brgp3kjue929 | 178 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_ivaps7pfb4rre4sspal1iv929p | 178 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_j2vedav11fs2sbrfj0v82opke0 | 178 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_jd5ejohhkmulhk1h7qaom7aa1a | 146 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_ktphsrmv26fdaoa8lvcetdiear | 178 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_l3hbpn6lqs1irm7ddanf0qrf83 | 178 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_laddi7ffctc2h9dpnepgk44p3l | 173 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_lrsejqetknnkfh7qqf661rqrga | 0 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_m2bmqf9q41cpnqokrrbf655559 | 78 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_mcm5v3je5k5rk27lr3v96fn0t2 | 253 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_mr4kab38k093m1shh6njvh6olg | 187 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_n6v0r2k1dspia3mrcrsl7a1j7s | 229 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_n72o6rnl76jgv884aem79oha9m | 0 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_nmegc1kj308uq19ubpb2q67j6s | 239 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_npmbt4asdildatk7m8kvk07c4t | 229 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_nrmdqod6jfdpct00tglt5jgh4s | 216 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_o5bvtut5k2db4aeh1ak43f9e39 | 178 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_ol553ii8938ec821qaa8pvljqr | 229 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_osi11t0ukff3akt65hce6e1amk | 178 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_p5gqfgc868mlr97nuqvp06bjks | 0 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_q1fv8oqhth98j7fucqpmai8fia | 178 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_qbqna3o1sbqqbgqdkfdl71okbj | 229 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_r06ilfugfe9arsqjm1lm8h03po | 178 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_rdpqba230bh13ka5opmqluu0r0 | 178 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_scdd03soa21om7ac17ndl3c0eg | 0 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_sn4k0i0dua58vkmjba6r6sn103 | 239 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_sqerqturipht6p073p9c542l54 | 187 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_supersim123 | 263 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_t50qnrb4jnnlarkvtgoj5o4esv | 178 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_tvs26ovdlpu7pja8dmgaf0ieu0 | 187 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_u2lgp6tc60h0elfmuckrr5rkjg | 229 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_u6mbjb8c250uoojiue8qjjrgcc | 0 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_u8g2mauhd18sljbks4okmlvu5i | 0 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_u9og4ukdq1fm9e96i7jc4aincv | 173 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_ugj0oq8j9b4v9t3vadboo6v4tv | 78 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_unii9s164k22facoti49323ejp | 146 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_uro34ntvdvld9tnitqtg3509uv | 229 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_us822158s9vtijnbpgj6pneqe7 | 229 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| storage/sessions/sess_vk3lnm49rdrs78136nvd017rbl | 187 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| uploads/purchases/69d00e8d270a2.pdf | 1375620 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| uploads/settings/69d1867f65e9f.png | 18060 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| uploads/settings/69d1875d9b909.png | 18060 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| uploads/tenants/4/settings/69dd4599ebf1e.png | 838149 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| uploads/tenants/5/settings/69d478f1a8aba.jpg | 30578 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| uploads/tenants/6/settings/69d45f04a46fd.jpg | 187762 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| uploads/tenants/7/settings/69d67392e36fe.jpg | 187762 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/composer/LICENSE | 1070 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/dompdf/lib/fonts/Courier-Bold.afm | 15827 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/dompdf/lib/fonts/Courier-BoldOblique.afm | 15887 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/dompdf/lib/fonts/Courier-Oblique.afm | 15938 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/dompdf/lib/fonts/Courier.afm | 15826 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/dompdf/lib/fonts/DejaVuSans-Bold.ttf | 705684 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/dompdf/lib/fonts/DejaVuSans-Bold.ufm | 213432 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/dompdf/lib/fonts/DejaVuSans-Bold.ufm.json | 273671 bytes | long base64-like payload | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/dompdf/lib/fonts/DejaVuSans-BoldOblique.ttf | 643292 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/dompdf/lib/fonts/DejaVuSans-BoldOblique.ufm | 197682 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/dompdf/lib/fonts/DejaVuSans-Oblique.ttf | 635416 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/dompdf/lib/fonts/DejaVuSans-Oblique.ufm | 187007 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/dompdf/lib/fonts/DejaVuSans.ttf | 757076 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/dompdf/lib/fonts/DejaVuSans.ufm | 226679 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/dompdf/lib/fonts/DejaVuSans.ufm.json | 273582 bytes | long base64-like payload | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/dompdf/lib/fonts/DejaVuSansMono-Bold.ttf | 331992 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/dompdf/lib/fonts/DejaVuSansMono-Bold.ufm | 119821 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/dompdf/lib/fonts/DejaVuSansMono-BoldOblique.ttf | 253580 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/dompdf/lib/fonts/DejaVuSansMono-BoldOblique.ufm | 98124 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/dompdf/lib/fonts/DejaVuSansMono-Oblique.ttf | 251932 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/dompdf/lib/fonts/DejaVuSansMono-Oblique.ufm | 98107 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/dompdf/lib/fonts/DejaVuSansMono.ttf | 340712 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/dompdf/lib/fonts/DejaVuSansMono.ufm | 119770 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/dompdf/lib/fonts/DejaVuSerif-Bold.ttf | 356088 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/dompdf/lib/fonts/DejaVuSerif-Bold.ufm | 136331 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/dompdf/lib/fonts/DejaVuSerif-BoldItalic.ttf | 347460 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/dompdf/lib/fonts/DejaVuSerif-BoldItalic.ufm | 133558 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/dompdf/lib/fonts/DejaVuSerif-Italic.ttf | 345996 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/dompdf/lib/fonts/DejaVuSerif-Italic.ufm | 133199 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/dompdf/lib/fonts/DejaVuSerif.ttf | 380132 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/dompdf/lib/fonts/DejaVuSerif.ufm | 136367 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/dompdf/lib/fonts/Helvetica-Bold.afm | 72244 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/dompdf/lib/fonts/Helvetica-BoldOblique.afm | 72340 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/dompdf/lib/fonts/Helvetica-Oblique.afm | 77591 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/dompdf/lib/fonts/Helvetica.afm | 77492 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/dompdf/lib/fonts/Symbol.afm | 9953 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/dompdf/lib/fonts/Times-Bold.afm | 66987 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/dompdf/lib/fonts/Times-BoldItalic.afm | 62173 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/dompdf/lib/fonts/Times-Italic.afm | 69143 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/dompdf/lib/fonts/Times-Roman.afm | 63026 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/dompdf/lib/fonts/ZapfDingbats.afm | 9752 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/dompdf/lib/res/broken_image.png | 618 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/dompdf/lib/res/broken_image.svg | 581 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/dompdf/lib/res/sRGB2014.icc | 3024 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/dompdf/lib/res/sRGB2014.icc.LICENSE | 596 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/dompdf/LICENSE.LGPL | 24352 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/dompdf/VERSION | 6 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/php-font-lib/LICENSE | 24362 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/php-font-lib/maps/adobe-standard-encoding.map | 7861 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/php-font-lib/maps/cp1250.map | 4797 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/php-font-lib/maps/cp1251.map | 5031 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/php-font-lib/maps/cp1252.map | 4792 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/php-font-lib/maps/cp1253.map | 4494 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/php-font-lib/maps/cp1254.map | 4772 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/php-font-lib/maps/cp1255.map | 4531 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/php-font-lib/maps/cp1257.map | 4678 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/php-font-lib/maps/cp1258.map | 4740 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/php-font-lib/maps/cp874.map | 4488 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/php-font-lib/maps/iso-8859-1.map | 4861 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/php-font-lib/maps/iso-8859-11.map | 4937 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/php-font-lib/maps/iso-8859-15.map | 4835 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/php-font-lib/maps/iso-8859-16.map | 4881 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/php-font-lib/maps/iso-8859-2.map | 4825 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/php-font-lib/maps/iso-8859-4.map | 4844 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/php-font-lib/maps/iso-8859-5.map | 4975 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/php-font-lib/maps/iso-8859-7.map | 4680 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/php-font-lib/maps/iso-8859-9.map | 4879 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/php-font-lib/maps/koi8-r.map | 4995 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/php-font-lib/maps/koi8-u.map | 4995 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/dompdf/php-svg-lib/LICENSE | 7652 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/masterminds/html5/CREDITS | 687 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/sabberworm/php-css-parser/LICENSE | 1104 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/thecodingmachine/safe/generated/Exceptions/.gitkeep | 0 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |
| vendor/thecodingmachine/safe/LICENSE | 1072 bytes | binary/non-text content | file content is not human-readable / looks encoded | review manually; decrypt only if the file is required, otherwise archive or delete |

## 3) Temp / Backup / Orphan Candidates

### Temp / Backup-like Names

| Path | Size | Last modified |
| --- | --- | --- |
| includes/backup_manager.php | 337 bytes | 2026-04-19 15:53:05 |
| storage/_archived/2026-04-14/temp_index.html | 31059 bytes | 2026-04-07 18:58:15 |
| storage/_archived/2026-04-14/temp_tenants.html | 0 bytes | 2026-04-07 18:58:15 |
| storage/_archived/2026-04-14/tmp_actual_schema.sql | 45510 bytes | 2026-04-06 00:38:47 |
| storage/_archived/2026-04-14/tmp_cp1252.txt | 33 bytes | 2026-04-05 21:49:20 |
| storage/_archived/2026-04-14/tmp_cp1256.txt | 33 bytes | 2026-04-05 21:49:20 |
| storage/_archived/2026-04-14/tmp_fix.txt | 33 bytes | 2026-04-05 21:49:10 |
| storage/_archived/2026-04-14/tmp_latin1.txt | 33 bytes | 2026-04-05 21:49:20 |
| storage/_archived/2026-04-14/_tmp_ar.txt | 30 bytes | 2026-04-05 22:17:39 |
| storage/_archived/2026-04-14/_tmp_business_logic_replacement.txt | 23122 bytes | 2026-04-05 22:11:27 |

### Orphan Candidates

| Path | Last modified | Reason | Recommendation |
| --- | --- | --- | --- |
| check_print_mode.php | 2026-04-19 23:20:18 | no references found in project source | archive first, then delete if still unused |
| CLAUDE.md | 2026-04-20 02:05:04 | no references found in project source | archive first, then delete if still unused |
| docs/accounting_execution_roadmap.md | 2026-04-19 21:25:16 | no references found in project source | archive first, then delete if still unused |
| docs/accounting_system_assessment_and_gap_analysis.md | 2026-04-19 21:23:56 | no references found in project source | archive first, then delete if still unused |
| docs/audit_enforcement_closure.md | 2026-04-19 21:51:19 | no references found in project source | archive first, then delete if still unused |
| docs/encoding_repair_plan.md | 2026-04-19 17:28:16 | no references found in project source | archive first, then delete if still unused |
| docs/implementation_plan.md | 2026-04-20 19:44:21 | no references found in project source | archive first, then delete if still unused |
| docs/printing-unification.md | 2026-04-13 21:52:58 | no references found in project source | archive first, then delete if still unused |
| docs/repair_progress_2026-04-19.md | 2026-04-19 16:03:04 | no references found in project source | archive first, then delete if still unused |
| docs/system_assessment_and_repair_plan.md | 2026-04-19 15:22:46 | no references found in project source | archive first, then delete if still unused |
| docs/user_action_audit_plan.md | 2026-04-19 16:26:42 | no references found in project source | archive first, then delete if still unused |
| docs/user_audit_execution_checklist.md | 2026-04-19 16:29:58 | no references found in project source | archive first, then delete if still unused |
| includes/backup_manager.php | 2026-04-19 15:53:05 | temporary/backup-style filename | move to archive or delete after verification |
| scripts/apply_accounting_migration.php | 2026-04-19 21:52:05 | no references found in project source | archive first, then delete if still unused |
| scripts/apply_auth_migration.php | 2026-04-19 18:21:01 | no references found in project source | archive first, then delete if still unused |
| scripts/audit_smoke_check.php | 2026-04-19 16:42:36 | no references found in project source | archive first, then delete if still unused |
| scripts/convert_legacy_mysql_dump.php | 2026-04-13 20:20:03 | no references found in project source | archive first, then delete if still unused |
| scripts/core_helper_smoke_check.php | 2026-04-19 16:06:13 | no references found in project source | archive first, then delete if still unused |
| scripts/report_center_smoke_check.php | 2026-04-19 16:18:55 | no references found in project source | archive first, then delete if still unused |
| scripts/role_navigation_smoke_check.php | 2026-04-07 18:38:10 | no references found in project source | archive first, then delete if still unused |
| scripts/tenant_smoke_check.php | 2026-04-13 19:44:16 | no references found in project source | archive first, then delete if still unused |
| scripts/validate_postgres_conversion.php | 2026-04-13 20:44:39 | no references found in project source | archive first, then delete if still unused |
| storage/backups/legacy_backup_report.md | 2026-04-13 21:08:38 | no references found in project source | archive first, then delete if still unused |
| storage/cache/0d9fa3e94d7dd057799cf8248f92f2a4ff960a16.cache.php | 2026-04-19 22:32:41 | no references found in project source | archive first, then delete if still unused |
| storage/cache/2088c380057b313c0d60c302b9cd0e9729a88563.cache.php | 2026-04-19 17:48:12 | no references found in project source | archive first, then delete if still unused |
| storage/cache/21287fe7641625aa6e7aae7aff8bb02449a0ff6b.cache.php | 2026-04-19 17:18:53 | no references found in project source | archive first, then delete if still unused |
| storage/cache/35904bf82b6f74fb24cfec9ee1d6f54da2a8e8a1.cache.php | 2026-04-08 17:57:01 | no references found in project source | archive first, then delete if still unused |
| storage/cache/4cffb82f4fa99dc0a2be6fec156af3a3581a7361.cache.php | 2026-04-08 17:51:57 | no references found in project source | archive first, then delete if still unused |
| storage/cache/52913a876aa60ed0132e607fef81540784d150a3.cache.php | 2026-04-20 18:50:52 | no references found in project source | archive first, then delete if still unused |
| storage/cache/581049fe67723651d77a0c8f7e7bd508bc90c459.cache.php | 2026-04-07 19:45:47 | no references found in project source | archive first, then delete if still unused |
| storage/cache/5b93d1d412ec1d93155a8c5f1d4b06f1e6648a36.cache.php | 2026-04-06 22:55:00 | no references found in project source | archive first, then delete if still unused |
| storage/cache/60cffebb768492fea5a2f3c100f7fdd767fbc681.cache.php | 2026-04-19 22:32:41 | no references found in project source | archive first, then delete if still unused |
| storage/cache/60f645eb91c3aa5877d22e586cc363945ac14553.cache.php | 2026-04-19 23:23:35 | no references found in project source | archive first, then delete if still unused |
| storage/cache/61d8318bf521a41effcbfb461c2f20b55ab88acf.cache.php | 2026-04-06 22:55:00 | no references found in project source | archive first, then delete if still unused |
| storage/cache/6422fd6f16f08c8f845e9bc4249d830fa6e05405.cache.php | 2026-04-19 17:48:12 | no references found in project source | archive first, then delete if still unused |
| storage/cache/64fce72d8fea0169e0053e90fe4c9aed843161d0.cache.php | 2026-04-08 15:23:49 | no references found in project source | archive first, then delete if still unused |
| storage/cache/6d98175d1f9e7dc6c4b026a656a75ca767949bd6.cache.php | 2026-04-19 16:15:26 | no references found in project source | archive first, then delete if still unused |
| storage/cache/945742faaed97ef4bd62c48548a835f72ce14f33.cache.php | 2026-04-08 17:51:57 | no references found in project source | archive first, then delete if still unused |
| storage/cache/945c0f356f35dea57f9fe9615fc16cec0ecdc4b6.cache.php | 2026-04-19 16:15:26 | no references found in project source | archive first, then delete if still unused |
| storage/cache/abcf5bfd8ef148f56e71f40caf3f8bfe78b60cb0.cache.php | 2026-04-13 21:30:33 | no references found in project source | archive first, then delete if still unused |
| storage/cache/ad22b413077ee5df8a993cf577ff9f83517506f7.cache.php | 2026-04-19 22:09:05 | no references found in project source | archive first, then delete if still unused |
| storage/cache/bae9fc16e93d71c407e3ba57f43a61dd228fa1fd.cache.php | 2026-04-08 02:47:22 | no references found in project source | archive first, then delete if still unused |
| storage/cache/bd5a6e62199bd62becb9984bc520f62bc8b195f2.cache.php | 2026-04-08 02:47:22 | no references found in project source | archive first, then delete if still unused |
| storage/cache/cd401fc85d9932f1fbdae9e563bb4b9f32f76f78.cache.php | 2026-04-08 15:23:49 | no references found in project source | archive first, then delete if still unused |
| storage/cache/f4048a9f3e998d17160ebba7487c4c376062af4a.cache.php | 2026-04-13 22:38:26 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_070nj2f53jve1mrdie9mni3pqm | 2026-04-19 16:19:46 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_0kbfgjgk0prh8gp3svtctr7l52 | 2026-04-19 17:02:19 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_1et4ecov9g27makubkjtc43ick | 2026-04-19 23:18:50 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_1j594uteafa07mqmi14fsn7rvn | 2026-04-19 16:12:33 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_1sarv3ilapsd5nm9htrds9rheb | 2026-04-19 23:11:36 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_2573703djvq13hvutug1tmg1qo | 2026-04-19 16:13:25 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_2e16h4h91rorcs2fhv7282uv01 | 2026-04-19 23:14:29 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_3r73vqfu27ad71oe4lqi6vbsci | 2026-04-19 23:14:18 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_4elcqdtujsgslpdindkcmplj4t | 2026-04-19 16:43:13 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_5af08butvrerk4ro39b0r4o352 | 2026-04-19 23:19:07 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_6cf7vrev5tagq7sksvch9ndjb6 | 2026-04-19 16:20:07 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_6mskp8co9cftq1ml7a1hqf7epr | 2026-04-19 16:20:07 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_70bq5j3mf0ueptnb1kn23eullu | 2026-04-19 17:01:20 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_76qtbmusrbcn4m0bqjvdir3vql | 2026-04-19 21:31:35 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_7fd5gj7vbacqbem7oih1kndh4a | 2026-04-19 23:21:12 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_9033i92endvp8dtkpomvmka4pu | 2026-04-19 17:15:34 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_92vbj996kjgvvqll3igi2fk87v | 2026-04-19 23:14:06 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_95bfg7k0uji4an76aup0nn8gni | 2026-04-19 18:21:06 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_ac807mbvbssvil3jqi31pt1ce9 | 2026-04-19 17:02:20 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_ajd3iqdc4h1kk9j6jh4lchfis3 | 2026-04-19 21:41:09 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_b9p5g4otg6hhrvcjfokseoghkn | 2026-04-19 21:25:42 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_bh3qub7gd2591vn2bav1f2cu5u | 2026-04-19 16:57:53 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_c7moenem42tfa5rqgb9552a2v5 | 2026-04-19 21:26:01 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_clig1aq7cobn7r6k529cnu7pih | 2026-04-19 23:20:25 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_clq2tep44v058odd3ng49hnsnv | 2026-04-19 21:40:01 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_cstl2qcm9ievo8djs9i0s83jag | 2026-04-19 16:57:52 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_dtrrlmq6t2voibsativvlnigu5 | 2026-04-19 18:25:46 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_e95ac485kl09keg9fj77nfdc5i | 2026-04-19 16:57:53 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_emea3lipa89sdrcfpdlj9rd8fk | 2026-04-19 23:15:54 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_f6eug7odjme64k0csb96ivqi1v | 2026-04-20 18:50:53 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_f9h6svc3g2knfojbf4ho9nbbm4 | 2026-04-19 21:37:20 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_fcubg4ar7jho6ncrq2p4lf3fb7 | 2026-04-19 17:16:48 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_g24k8iaqhgc8mj13ca0br922mg | 2026-04-19 23:26:25 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_h6s1n4bhagmp80319ugtr12d2h | 2026-04-19 23:21:28 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_h89utrj2kg6f82brgp3kjue929 | 2026-04-19 17:12:59 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_ivaps7pfb4rre4sspal1iv929p | 2026-04-19 17:18:56 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_j2vedav11fs2sbrfj0v82opke0 | 2026-04-19 16:48:36 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_jd5ejohhkmulhk1h7qaom7aa1a | 2026-04-19 23:27:57 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_ktphsrmv26fdaoa8lvcetdiear | 2026-04-19 16:18:37 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_l3hbpn6lqs1irm7ddanf0qrf83 | 2026-04-19 16:17:30 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_laddi7ffctc2h9dpnepgk44p3l | 2026-04-19 21:35:11 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_lrsejqetknnkfh7qqf661rqrga | 2026-04-19 17:02:20 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_mcm5v3je5k5rk27lr3v96fn0t2 | 2026-04-19 23:13:05 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_mr4kab38k093m1shh6njvh6olg | 2026-04-19 16:43:13 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_n6v0r2k1dspia3mrcrsl7a1j7s | 2026-04-19 23:28:25 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_n72o6rnl76jgv884aem79oha9m | 2026-04-19 23:13:54 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_npmbt4asdildatk7m8kvk07c4t | 2026-04-19 23:26:08 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_nrmdqod6jfdpct00tglt5jgh4s | 2026-04-19 18:21:20 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_o5bvtut5k2db4aeh1ak43f9e39 | 2026-04-19 17:02:13 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_ol553ii8938ec821qaa8pvljqr | 2026-04-19 23:19:36 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_osi11t0ukff3akt65hce6e1amk | 2026-04-19 16:48:36 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_p5gqfgc868mlr97nuqvp06bjks | 2026-04-19 21:26:37 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_q1fv8oqhth98j7fucqpmai8fia | 2026-04-19 16:43:04 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_qbqna3o1sbqqbgqdkfdl71okbj | 2026-04-19 23:22:19 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_r06ilfugfe9arsqjm1lm8h03po | 2026-04-19 17:01:36 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_rdpqba230bh13ka5opmqluu0r0 | 2026-04-19 17:02:20 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_scdd03soa21om7ac17ndl3c0eg | 2026-04-19 16:48:36 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_sqerqturipht6p073p9c542l54 | 2026-04-19 16:16:22 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_t50qnrb4jnnlarkvtgoj5o4esv | 2026-04-19 17:05:43 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_u2lgp6tc60h0elfmuckrr5rkjg | 2026-04-19 23:22:19 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_u6mbjb8c250uoojiue8qjjrgcc | 2026-04-19 18:20:30 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_u8g2mauhd18sljbks4okmlvu5i | 2026-04-19 16:43:13 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_u9og4ukdq1fm9e96i7jc4aincv | 2026-04-19 21:38:04 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_unii9s164k22facoti49323ejp | 2026-04-19 23:27:36 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_uro34ntvdvld9tnitqtg3509uv | 2026-04-19 23:27:05 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_us822158s9vtijnbpgj6pneqe7 | 2026-04-19 23:34:32 | no references found in project source | archive first, then delete if still unused |
| storage/sessions/sess_vk3lnm49rdrs78136nvd017rbl | 2026-04-19 16:19:46 | no references found in project source | archive first, then delete if still unused |
| storage/_archived/2026-04-14/temp_index.html | 2026-04-07 18:58:15 | temporary/backup-style filename | move to archive or delete after verification |
| storage/_archived/2026-04-14/temp_tenants.html | 2026-04-07 18:58:15 | temporary/backup-style filename | move to archive or delete after verification |
| storage/_archived/2026-04-14/tmp_actual_schema.sql | 2026-04-06 00:38:47 | temporary/backup-style filename | move to archive or delete after verification |
| storage/_archived/2026-04-14/tmp_cp1252.txt | 2026-04-05 21:49:20 | temporary/backup-style filename | move to archive or delete after verification |
| storage/_archived/2026-04-14/tmp_cp1256.txt | 2026-04-05 21:49:20 | temporary/backup-style filename | move to archive or delete after verification |
| storage/_archived/2026-04-14/tmp_fix.txt | 2026-04-05 21:49:10 | temporary/backup-style filename | move to archive or delete after verification |
| storage/_archived/2026-04-14/tmp_latin1.txt | 2026-04-05 21:49:20 | temporary/backup-style filename | move to archive or delete after verification |
| storage/_archived/2026-04-14/_tmp_ar.txt | 2026-04-05 22:17:39 | temporary/backup-style filename | move to archive or delete after verification |
| storage/_archived/2026-04-14/_tmp_business_logic_replacement.txt | 2026-04-05 22:11:27 | temporary/backup-style filename | move to archive or delete after verification |
| test_perm.php | 2026-04-19 23:15:47 | no references found in project source | archive first, then delete if still unused |
| test_render_audit.php | 2026-04-19 23:13:46 | no references found in project source | archive first, then delete if still unused |
| test_view.php | 2026-04-19 23:19:51 | no references found in project source | archive first, then delete if still unused |
| tools/find_mojibake.php | 2026-04-11 22:50:58 | no references found in project source | archive first, then delete if still unused |
| vendor/composer/autoload_classmap.php | 2026-04-06 01:54:20 | no references found in project source | archive first, then delete if still unused |
| vendor/composer/autoload_files.php | 2026-04-06 01:54:20 | no references found in project source | archive first, then delete if still unused |
| vendor/composer/autoload_namespaces.php | 2026-04-06 01:54:20 | no references found in project source | archive first, then delete if still unused |
| vendor/composer/autoload_psr4.php | 2026-04-06 01:54:20 | no references found in project source | archive first, then delete if still unused |
| vendor/composer/installed.json | 2026-04-06 01:54:17 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/lib/fonts/Helvetica-Bold.afm.json | 2026-04-06 22:42:41 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/lib/fonts/Helvetica.afm.json | 2026-04-06 22:42:41 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/lib/fonts/mustRead.html | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/phpunit.xml | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/Adapter/GD.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/Adapter/PDFLib.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/Canvas.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/CanvasFactory.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/Cellmap.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/Css/AttributeTranslator.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/Css/Color.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/Css/Content/Attr.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/Css/Content/CloseQuote.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/Css/Content/ContentPart.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/Css/Content/Counter.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/Css/Content/Counters.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/Css/Content/NoCloseQuote.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/Css/Content/NoOpenQuote.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/Css/Content/OpenQuote.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/Css/Content/StringPart.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/Css/Style.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/Css/Stylesheet.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/Dompdf.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/FontMetrics.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/Frame/Factory.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/Frame/FrameListIterator.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/Frame/FrameTree.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/Frame/FrameTreeIterator.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/Frame.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/FrameDecorator/AbstractFrameDecorator.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/FrameDecorator/Block.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/FrameDecorator/Inline.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/FrameDecorator/ListBullet.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/FrameDecorator/ListBulletImage.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/FrameDecorator/NullFrameDecorator.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/FrameDecorator/Page.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/FrameDecorator/TableCell.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/FrameDecorator/TableRow.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/FrameDecorator/TableRowGroup.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/FrameReflower/AbstractFrameReflower.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/FrameReflower/Block.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/FrameReflower/Inline.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/FrameReflower/ListBullet.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/FrameReflower/NullFrameReflower.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/FrameReflower/Page.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/FrameReflower/TableCell.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/FrameReflower/TableRow.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/FrameReflower/TableRowGroup.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/Helpers.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/JavascriptEmbedder.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/LineBox.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/PhpEvaluator.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/Positioner/Absolute.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/Positioner/AbstractPositioner.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/Positioner/Block.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/Positioner/Fixed.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/Positioner/Inline.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/Positioner/ListBullet.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/Positioner/NullPositioner.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/Positioner/TableCell.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/Positioner/TableRow.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/Renderer/AbstractRenderer.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/Renderer/Block.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/Renderer/Inline.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/Renderer/ListBullet.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/Renderer/TableCell.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/Renderer/TableRow.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/Renderer/TableRowGroup.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/dompdf/src/Renderer.php | 2026-03-03 14:54:37 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-font-lib/src/FontLib/AdobeFontMetrics.php | 2026-01-20 15:10:26 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-font-lib/src/FontLib/BinaryStream.php | 2026-01-20 15:10:26 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-font-lib/src/FontLib/EncodingMap.php | 2026-01-20 15:10:26 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-font-lib/src/FontLib/EOT/File.php | 2026-01-20 15:10:26 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-font-lib/src/FontLib/Exception/FontNotFoundException.php | 2026-01-20 15:10:26 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-font-lib/src/FontLib/Glyph/Outline.php | 2026-01-20 15:10:26 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-font-lib/src/FontLib/Glyph/OutlineComponent.php | 2026-01-20 15:10:26 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-font-lib/src/FontLib/Glyph/OutlineComposite.php | 2026-01-20 15:10:26 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-font-lib/src/FontLib/Glyph/OutlineSimple.php | 2026-01-20 15:10:26 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-font-lib/src/FontLib/OpenType/File.php | 2026-01-20 15:10:26 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-font-lib/src/FontLib/OpenType/TableDirectoryEntry.php | 2026-01-20 15:10:26 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-font-lib/src/FontLib/Table/DirectoryEntry.php | 2026-01-20 15:10:26 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-font-lib/src/FontLib/Table/Type/cmap.php | 2026-01-20 15:10:26 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-font-lib/src/FontLib/Table/Type/cvt.php | 2026-01-20 15:10:26 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-font-lib/src/FontLib/Table/Type/fpgm.php | 2026-01-20 15:10:26 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-font-lib/src/FontLib/Table/Type/head.php | 2026-01-20 15:10:26 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-font-lib/src/FontLib/Table/Type/hhea.php | 2026-01-20 15:10:26 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-font-lib/src/FontLib/Table/Type/hmtx.php | 2026-01-20 15:10:26 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-font-lib/src/FontLib/Table/Type/kern.php | 2026-01-20 15:10:26 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-font-lib/src/FontLib/Table/Type/loca.php | 2026-01-20 15:10:26 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-font-lib/src/FontLib/Table/Type/maxp.php | 2026-01-20 15:10:26 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-font-lib/src/FontLib/Table/Type/name.php | 2026-01-20 15:10:26 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-font-lib/src/FontLib/Table/Type/nameRecord.php | 2026-01-20 15:10:26 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-font-lib/src/FontLib/Table/Type/os2.php | 2026-01-20 15:10:26 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-font-lib/src/FontLib/Table/Type/post.php | 2026-01-20 15:10:26 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-font-lib/src/FontLib/Table/Type/prep.php | 2026-01-20 15:10:26 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-font-lib/src/FontLib/TrueType/Collection.php | 2026-01-20 15:10:26 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-font-lib/src/FontLib/TrueType/File.php | 2026-01-20 15:10:26 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-font-lib/src/FontLib/TrueType/TableDirectoryEntry.php | 2026-01-20 15:10:26 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-font-lib/src/FontLib/WOFF/File.php | 2026-01-20 15:10:26 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-font-lib/src/FontLib/WOFF/TableDirectoryEntry.php | 2026-01-20 15:10:26 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-svg-lib/src/Svg/CssLength.php | 2026-04-06 01:54:15 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-svg-lib/src/Svg/DefaultStyle.php | 2026-04-06 01:54:15 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-svg-lib/src/Svg/Document.php | 2026-04-06 01:54:15 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-svg-lib/src/Svg/Gradient/Stop.php | 2026-04-06 01:54:15 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-svg-lib/src/Svg/Style.php | 2026-04-06 01:54:15 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-svg-lib/src/Svg/Surface/SurfaceCpdf.php | 2026-04-06 01:54:15 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-svg-lib/src/Svg/Surface/SurfaceInterface.php | 2026-04-06 01:54:15 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-svg-lib/src/Svg/Surface/SurfacePDFLib.php | 2026-04-06 01:54:15 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-svg-lib/src/Svg/Tag/AbstractTag.php | 2026-04-06 01:54:15 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-svg-lib/src/Svg/Tag/Anchor.php | 2026-04-06 01:54:15 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-svg-lib/src/Svg/Tag/Circle.php | 2026-04-06 01:54:15 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-svg-lib/src/Svg/Tag/ClipPath.php | 2026-04-06 01:54:15 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-svg-lib/src/Svg/Tag/Ellipse.php | 2026-04-06 01:54:15 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-svg-lib/src/Svg/Tag/Group.php | 2026-04-06 01:54:15 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-svg-lib/src/Svg/Tag/LinearGradient.php | 2026-04-06 01:54:15 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-svg-lib/src/Svg/Tag/Path.php | 2026-04-06 01:54:15 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-svg-lib/src/Svg/Tag/Polygon.php | 2026-04-06 01:54:15 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-svg-lib/src/Svg/Tag/Polyline.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-svg-lib/src/Svg/Tag/RadialGradient.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-svg-lib/src/Svg/Tag/Rect.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-svg-lib/src/Svg/Tag/Shape.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-svg-lib/src/Svg/Tag/Stop.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-svg-lib/src/Svg/Tag/StyleTag.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-svg-lib/src/Svg/Tag/Symbol.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/dompdf/php-svg-lib/src/Svg/Tag/UseTag.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/masterminds/html5/bin/entities.php | 2025-07-25 11:04:22 | no references found in project source | archive first, then delete if still unused |
| vendor/masterminds/html5/RELEASE.md | 2025-07-25 11:04:22 | no references found in project source | archive first, then delete if still unused |
| vendor/masterminds/html5/src/HTML5/Elements.php | 2025-07-25 11:04:22 | no references found in project source | archive first, then delete if still unused |
| vendor/masterminds/html5/src/HTML5/Entities.php | 2025-07-25 11:04:22 | no references found in project source | archive first, then delete if still unused |
| vendor/masterminds/html5/src/HTML5/InstructionProcessor.php | 2025-07-25 11:04:22 | no references found in project source | archive first, then delete if still unused |
| vendor/masterminds/html5/src/HTML5/Parser/CharacterReference.php | 2025-07-25 11:04:22 | no references found in project source | archive first, then delete if still unused |
| vendor/masterminds/html5/src/HTML5/Parser/DOMTreeBuilder.php | 2025-07-25 11:04:22 | no references found in project source | archive first, then delete if still unused |
| vendor/masterminds/html5/src/HTML5/Parser/EventHandler.php | 2025-07-25 11:04:22 | no references found in project source | archive first, then delete if still unused |
| vendor/masterminds/html5/src/HTML5/Parser/FileInputStream.php | 2025-07-25 11:04:22 | no references found in project source | archive first, then delete if still unused |
| vendor/masterminds/html5/src/HTML5/Parser/InputStream.php | 2025-07-25 11:04:22 | no references found in project source | archive first, then delete if still unused |
| vendor/masterminds/html5/src/HTML5/Parser/ParseError.php | 2025-07-25 11:04:22 | no references found in project source | archive first, then delete if still unused |
| vendor/masterminds/html5/src/HTML5/Parser/Scanner.php | 2025-07-25 11:04:22 | no references found in project source | archive first, then delete if still unused |
| vendor/masterminds/html5/src/HTML5/Parser/StringInputStream.php | 2025-07-25 11:04:22 | no references found in project source | archive first, then delete if still unused |
| vendor/masterminds/html5/src/HTML5/Parser/Tokenizer.php | 2025-07-25 11:04:22 | no references found in project source | archive first, then delete if still unused |
| vendor/masterminds/html5/src/HTML5/Parser/TreeBuildingRules.php | 2025-07-25 11:04:22 | no references found in project source | archive first, then delete if still unused |
| vendor/masterminds/html5/src/HTML5/Parser/UTF8Utils.php | 2025-07-25 11:04:22 | no references found in project source | archive first, then delete if still unused |
| vendor/masterminds/html5/src/HTML5/Serializer/HTML5Entities.php | 2025-07-25 11:04:22 | no references found in project source | archive first, then delete if still unused |
| vendor/masterminds/html5/src/HTML5/Serializer/OutputRules.php | 2025-07-25 11:04:22 | no references found in project source | archive first, then delete if still unused |
| vendor/masterminds/html5/src/HTML5/Serializer/RulesInterface.php | 2025-07-25 11:04:22 | no references found in project source | archive first, then delete if still unused |
| vendor/masterminds/html5/src/HTML5/Serializer/Traverser.php | 2025-07-25 11:04:22 | no references found in project source | archive first, then delete if still unused |
| vendor/masterminds/html5/src/HTML5.php | 2025-07-25 11:04:22 | no references found in project source | archive first, then delete if still unused |
| vendor/masterminds/html5/UPGRADING.md | 2025-07-25 11:04:22 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/Comment/Comment.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/Comment/Commentable.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/Comment/CommentContainer.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/CSSElement.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/CSSList/AtRuleBlockList.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/CSSList/CSSBlockList.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/CSSList/CSSList.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/CSSList/CSSListItem.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/CSSList/Document.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/CSSList/KeyFrame.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/OutputFormat.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/OutputFormatter.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/Parser.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/Parsing/Anchor.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/Parsing/OutputException.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/Parsing/ParserState.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/Parsing/SourceException.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/Parsing/UnexpectedEOFException.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/Parsing/UnexpectedTokenException.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/Position/Position.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/Position/Positionable.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/Property/AtRule.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/Property/Charset.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/Property/CSSNamespace.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/Property/Declaration.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/Property/Import.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/Property/KeyframeSelector.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/Property/Selector/Combinator.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/Property/Selector/Component.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/Property/Selector/CompoundSelector.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/Property/Selector/SpecificityCalculator.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/Property/Selector.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/Renderable.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/RuleSet/AtRuleSet.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/RuleSet/DeclarationBlock.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/RuleSet/DeclarationList.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/RuleSet/LegacyDeclarationListMethods.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/RuleSet/RuleSet.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/Settings.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/ShortClassNameProvider.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/Value/CalcFunction.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/Value/CalcRuleValueList.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/Value/Color.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/Value/CSSFunction.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/Value/CSSString.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/Value/LineName.php | 2026-04-06 01:54:16 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/Value/PrimitiveValue.php | 2026-04-06 01:54:17 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/Value/RuleValueList.php | 2026-04-06 01:54:17 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/Value/Size.php | 2026-04-06 01:54:17 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/Value/Value.php | 2026-04-06 01:54:17 | no references found in project source | archive first, then delete if still unused |
| vendor/sabberworm/php-css-parser/src/Value/ValueList.php | 2026-04-06 01:54:17 | no references found in project source | archive first, then delete if still unused |
| vendor/thecodingmachine/safe/generated/functionsList.php | 2026-02-04 19:08:13 | no references found in project source | archive first, then delete if still unused |

## 4) Duplicate File Groups

- `scripts/.tmp_sessions/sess_3nmrt688but85mb31kagne8qgf`, `storage/sessions/sess_1j594uteafa07mqmi14fsn7rvn`, `storage/sessions/sess_2573703djvq13hvutug1tmg1qo`, `storage/sessions/sess_6cf7vrev5tagq7sksvch9ndjb6`, `storage/sessions/sess_702kfju3juje7rddokuoe08147`, `storage/sessions/sess_ac807mbvbssvil3jqi31pt1ce9`, `storage/sessions/sess_biac5k3a2l1e36kj902dv8nub4`, `storage/sessions/sess_cksftkbnd17proa37d9krbi1kb`, `storage/sessions/sess_e95ac485kl09keg9fj77nfdc5i`, `storage/sessions/sess_ev7quht4mdjl6u6c9sge62r9du`, `storage/sessions/sess_mr4kab38k093m1shh6njvh6olg`, `storage/sessions/sess_sqerqturipht6p073p9c542l54`, `storage/sessions/sess_tvs26ovdlpu7pja8dmgaf0ieu0`, `storage/sessions/sess_vk3lnm49rdrs78136nvd017rbl`
- `storage/backups/tenant_5/restore_log_20260407-231622.txt`, `storage/backups/tenant_5/restore_log_20260407-231913.txt`, `storage/backups/tenant_5/restore_log_20260407-232136.txt`
- `storage/sessions/sess_04ahjh5lsk4nt56fu2n68msv03`, `storage/sessions/sess_m2bmqf9q41cpnqokrrbf655559`, `storage/sessions/sess_ugj0oq8j9b4v9t3vadboo6v4tv`
- `storage/sessions/sess_070nj2f53jve1mrdie9mni3pqm`, `storage/sessions/sess_0kbfgjgk0prh8gp3svtctr7l52`, `storage/sessions/sess_4elcqdtujsgslpdindkcmplj4t`, `storage/sessions/sess_6mskp8co9cftq1ml7a1hqf7epr`, `storage/sessions/sess_70bq5j3mf0ueptnb1kn23eullu`, `storage/sessions/sess_9033i92endvp8dtkpomvmka4pu`, `storage/sessions/sess_bh3qub7gd2591vn2bav1f2cu5u`, `storage/sessions/sess_cstl2qcm9ievo8djs9i0s83jag`, `storage/sessions/sess_fcubg4ar7jho6ncrq2p4lf3fb7`, `storage/sessions/sess_h89utrj2kg6f82brgp3kjue929`, `storage/sessions/sess_ivaps7pfb4rre4sspal1iv929p`, `storage/sessions/sess_j2vedav11fs2sbrfj0v82opke0`, `storage/sessions/sess_ktphsrmv26fdaoa8lvcetdiear`, `storage/sessions/sess_l3hbpn6lqs1irm7ddanf0qrf83`, `storage/sessions/sess_o5bvtut5k2db4aeh1ak43f9e39`, `storage/sessions/sess_osi11t0ukff3akt65hce6e1amk`, `storage/sessions/sess_q1fv8oqhth98j7fucqpmai8fia`, `storage/sessions/sess_r06ilfugfe9arsqjm1lm8h03po`, `storage/sessions/sess_rdpqba230bh13ka5opmqluu0r0`, `storage/sessions/sess_t50qnrb4jnnlarkvtgoj5o4esv`
- `storage/sessions/sess_1et4ecov9g27makubkjtc43ick`, `storage/sessions/sess_emea3lipa89sdrcfpdlj9rd8fk`, `storage/sessions/sess_jd5ejohhkmulhk1h7qaom7aa1a`, `storage/sessions/sess_unii9s164k22facoti49323ejp`
- `storage/_archived/2026-04-14/temp_tenants.html`, `storage/sessions/sess_1sarv3ilapsd5nm9htrds9rheb`, `storage/sessions/sess_95bfg7k0uji4an76aup0nn8gni`, `storage/sessions/sess_b9p5g4otg6hhrvcjfokseoghkn`, `storage/sessions/sess_c7moenem42tfa5rqgb9552a2v5`, `storage/sessions/sess_clig1aq7cobn7r6k529cnu7pih`, `storage/sessions/sess_lrsejqetknnkfh7qqf661rqrga`, `storage/sessions/sess_n72o6rnl76jgv884aem79oha9m`, `storage/sessions/sess_p5gqfgc868mlr97nuqvp06bjks`, `storage/sessions/sess_scdd03soa21om7ac17ndl3c0eg`, `storage/sessions/sess_u6mbjb8c250uoojiue8qjjrgcc`, `storage/sessions/sess_u8g2mauhd18sljbks4okmlvu5i`, `vendor/thecodingmachine/safe/generated/Exceptions/.gitkeep`
- `storage/sessions/sess_76qtbmusrbcn4m0bqjvdir3vql`, `storage/sessions/sess_ajd3iqdc4h1kk9j6jh4lchfis3`, `storage/sessions/sess_clq2tep44v058odd3ng49hnsnv`, `storage/sessions/sess_f9h6svc3g2knfojbf4ho9nbbm4`, `storage/sessions/sess_laddi7ffctc2h9dpnepgk44p3l`, `storage/sessions/sess_u9og4ukdq1fm9e96i7jc4aincv`
- `storage/_archived/2026-04-14/tmp_cp1252.txt`, `storage/_archived/2026-04-14/tmp_cp1256.txt`, `storage/_archived/2026-04-14/tmp_fix.txt`, `storage/_archived/2026-04-14/tmp_latin1.txt`
- `uploads/settings/69d1867f65e9f.png`, `uploads/settings/69d1875d9b909.png`
- `uploads/tenants/6/settings/69d45f04a46fd.jpg`, `uploads/tenants/7/settings/69d67392e36fe.jpg`
- `vendor/thecodingmachine/safe/generated/8.2/rector-migrate.php`, `vendor/thecodingmachine/safe/generated/8.3/rector-migrate.php`

## 5) Safe Cleanup Strategy

1. Move temp/orphan candidates into `storage/_archived/YYYY-MM-DD/` first.
2. Keep the archive for 14 days before permanent deletion.
3. Delete empty files immediately only after excluding intentional placeholders like `.gitkeep`.
4. Investigate suspicious/encoded files manually before deleting; if they are not required, archive then remove.
5. Do not bulk-delete `vendor/` files; treat them as composer-managed unless a file is clearly temporary or broken.
