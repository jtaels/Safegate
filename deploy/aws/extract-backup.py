#!/usr/bin/env python3
"""Extract only the two regular files produced by backup-remote.sh."""
import pathlib
import shutil
import sys
import tarfile

root = pathlib.Path(sys.argv[1])
with tarfile.open(root / 'archive.tar.gz', 'r:gz') as archive:
    members = archive.getmembers()
    if len(members) != 2 or {m.name for m in members} != {'env', 'database.sql.gz'} or not all(m.isfile() for m in members):
        sys.exit('Ongeldig back-uparchief.')
    for member in members:
        with archive.extractfile(member) as source, (root / member.name).open('xb') as target:
            shutil.copyfileobj(source, target)
