# Gates: documented dealership API

OWNS: index.php, router.php, .htaccess, app/**, migrations/**, script.sql, api/**, tests/**, postman/**, README.md, .gitignore, GATES.md

Scope: Implement the public Riva Motors v1 API in the existing PHP/MySQL backend, with its documented payloads, validation, simulated checkout, and repeatable checks; preserve existing management routes.

- [x] G1: Every public operation has the documented route, response shape, filtering, finance, and error behavior
  CHECK: python3 tests/api_v1_test.py
  EXPECT: API V1 CHECKS PASSED
  EVIDENCE: automatic-evidence=v1; definition-sha256=f106b541c9920def570871a127ef2c35688ad852fc7bb56d2d035a48b3b711ba; exit=0; EXPECT=matched; output-sha256=28b83c6903fca9d45d8f84ff0fc1be11089dbb6e0a179a6e20615bd7d456532b; output-bytes=57; shell=/bin/sh; cwd=/Applications/MAMP/htdocs/BackendTeam; path=880e6d78f51e/67 entries

- [x] G2: PHP source and existing shell tests are syntactically valid
  CHECK: python3 tests/lint.py
  EXPECT: SOURCE CHECKS PASSED
  EVIDENCE: automatic-evidence=v1; definition-sha256=0a0e1a6ca738abcd5a7742f4f25be5687368291e7fcabfefc3d0d6b52d89f8b5; exit=0; EXPECT=matched; output-sha256=86919bae63b6e07130a3dfe834c2fcc13911c5fb7db2131b15d223ca870b1d59; output-bytes=21; shell=/bin/sh; cwd=/Applications/MAMP/htdocs/BackendTeam; path=880e6d78f51e/67 entries

- [x] G3: The saved API collection is structurally valid with assertions for every public operation
  CHECK: postman collection lint postman/collections/riva-motors
  EXPECT: No issues found
  EVIDENCE: automatic-evidence=v1; definition-sha256=e5de45179384597793208afe1ebb416f1bd4974b8945f0a443b9fa9e45467d92; exit=0; EXPECT=matched; output-sha256=290f6ac87ae8aa7f0507e50e067a5534e31818148edf41518075769248f592f5; output-bytes=61; shell=/bin/sh; cwd=/Applications/MAMP/htdocs/BackendTeam; path=880e6d78f51e/67 entries

- [x] G4: MySQL accepts fresh and incremental schemas without losing existing stock or permissions
  CHECK: MYSQL_TEST_SOCKET=/tmp/riva-mysql-check.sock python3 tests/migration_test.py
  EXPECT: MYSQL MIGRATION CHECKS PASSED
  EVIDENCE: automatic-evidence=v1; definition-sha256=8098f42e020b84e6d42fc48f7e61c4c96ad08ed64767824cfc4a36ec189e41bf; exit=0; EXPECT=matched; output-sha256=7c89690bc2a122e9db932a30018050a6d58107296d3bd497064932a75c32f8eb; output-bytes=110; shell=/bin/sh; cwd=/Applications/MAMP/htdocs/BackendTeam; path=880e6d78f51e/67 entries

- [x] G5: Backend setup, endpoint use, and any agreed contract deviation are documented
  EVIDENCE: Reviewed README.md against all eight OpenAPI paths, current config, fresh and upgrade schema paths, and executable test commands. It explicitly documents whole-euro rounding, legacy management compatibility, and the unchanged stored:false checkout contract.

- [x] G6: Existing management workflows and optional public car metadata remain functional
  CHECK: BASE=http://127.0.0.1:18087/index.php bash tests/api_test.sh
  EXPECT: ALL PASSED
  EVIDENCE: automatic-evidence=v1; definition-sha256=8db4e4f794989fdb7b32352885b7045be518ce6d62bea218df4fb203a2031513; exit=0; EXPECT=matched; output-sha256=22a52773acf90b234bab74db10a89075a1de31c60b6683c47f24e2acbfe66228; output-bytes=1088; shell=/bin/sh; cwd=/Applications/MAMP/htdocs/BackendTeam; path=880e6d78f51e/67 entries

- [x] G7: The downloaded source specification is syntactically valid OpenAPI
  CHECK: postman spec lint api/openapi.yaml --issueType=syntax
  EXPECT: No issues found
  EVIDENCE: automatic-evidence=v1; definition-sha256=b63ba34e95f471f369f49db543e07005031eb18dc6e99f8c56314743a64c9210; exit=0; EXPECT=matched; output-sha256=166fa6dbc612e219aa3aa12d1b5aa013eb2de3342c42588b2ed28fbe4d562cdf; output-bytes=105; shell=/bin/sh; cwd=/Applications/MAMP/htdocs/BackendTeam; path=880e6d78f51e/67 entries
