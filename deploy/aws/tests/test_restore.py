import io
import os
import pathlib
import subprocess
import tarfile
import tempfile
import unittest

ROOT = pathlib.Path(__file__).resolve().parents[1]


class RestoreSafetyTests(unittest.TestCase):
    def run_extract(self, entries):
        with tempfile.TemporaryDirectory() as directory:
            root = pathlib.Path(directory)
            with tarfile.open(root / 'archive.tar.gz', 'w:gz') as archive:
                for name, kind in entries:
                    member = tarfile.TarInfo(name)
                    member.type = kind
                    if kind == tarfile.REGTYPE:
                        member.size = 4
                        archive.addfile(member, io.BytesIO(b'test'))
                    else:
                        member.linkname = '../outside'
                        archive.addfile(member)
            result = subprocess.run(['python3', str(ROOT / 'extract-backup.py'), directory], capture_output=True)
            return result.returncode, {p.name for p in root.iterdir()}

    def test_extracts_only_expected_regular_files(self):
        code, files = self.run_extract([('env', tarfile.REGTYPE), ('database.sql.gz', tarfile.REGTYPE)])
        self.assertEqual(code, 0)
        self.assertEqual(files, {'archive.tar.gz', 'env', 'database.sql.gz'})

    def test_rejects_traversal_and_links_before_extracting(self):
        for entries in [
            [('env', tarfile.SYMTYPE), ('database.sql.gz', tarfile.REGTYPE)],
            [('../env', tarfile.REGTYPE), ('database.sql.gz', tarfile.REGTYPE)],
            [('env', tarfile.REGTYPE), ('env', tarfile.REGTYPE)],
        ]:
            with self.subTest(entries=entries):
                code, files = self.run_extract(entries)
                self.assertNotEqual(code, 0)
                self.assertEqual(files, {'archive.tar.gz'})

    def test_restore_refuses_existing_database_volume(self):
        with tempfile.TemporaryDirectory() as directory:
            sudo = pathlib.Path(directory) / 'sudo'
            sudo.write_text('#!/bin/sh\nexit 0\n')
            sudo.chmod(0o755)
            result = subprocess.run(
                ['bash', str(ROOT / 'install-app.sh'), 'restore'],
                env={**os.environ, 'PATH': directory + os.pathsep + os.environ['PATH']},
                capture_output=True,
                text=True,
            )
            self.assertNotEqual(result.returncode, 0)
            self.assertIn('Herstel vereist een nieuwe server', result.stderr)


if __name__ == '__main__':
    unittest.main()
