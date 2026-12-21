import os
import pathlib
import subprocess
import tempfile
import unittest

ROOT = pathlib.Path(__file__).resolve().parents[1]


class DeployTests(unittest.TestCase):
    def run_deploy(self, mode, dns='1.1.1.1'):
        with tempfile.TemporaryDirectory() as directory:
            root = pathlib.Path(directory)
            trace = root / 'trace'
            inventory = root / 'inventory.ini'
            inventory.write_text('[app]\nsafegate-app\n[bastion]\nsafegate-lab\n')
            (root / 'sitecustomize.py').write_text(
                'import socket\n'
                f'socket.getaddrinfo=lambda *args, **kwargs: [(socket.AF_INET, socket.SOCK_STREAM, 6, "", ("{dns}", 0))]\n'
            )
            commands = {
                'ssh': '#!/bin/sh\nif [ "$1" = "-G" ]; then echo "hostname 1.1.1.1"; exit 0; fi\nprintf "ssh %s\\n" "$*" >> "$TRACE"\ncat >/dev/null\n',
                'ansible-playbook': '#!/bin/sh\nprintf "ansible\\n" >> "$TRACE"\n',
                'curl': '#!/bin/sh\nprintf "curl\\n" >> "$TRACE"\n',
            }
            for name, script in commands.items():
                executable = root / name
                executable.write_text(script)
                executable.chmod(0o755)
            env = {**os.environ, 'PATH': directory + os.pathsep + os.environ['PATH'], 'PYTHONPATH': directory, 'TRACE': str(trace)}
            result = subprocess.run(['bash', str(ROOT / 'deploy.sh'), str(inventory), '1.1.1.1', mode], env=env, input='', text=True, capture_output=True)
            return result, trace.read_text() if trace.exists() else ''

    def test_runs_restore_with_provisioning_before_install(self):
        result, trace = self.run_deploy('restore')
        self.assertEqual(result.returncode, 0, result.stderr)
        self.assertLess(trace.index('ansible'), trace.index('bash /tmp/safegate-install-app.sh restore'))
        self.assertLess(trace.index('bash /tmp/safegate-install-app.sh restore'), trace.index('bash /tmp/safegate-install-proxy.sh'))
        self.assertIn('curl', trace)

    def test_rejects_stale_dns_before_server_changes(self):
        result, trace = self.run_deploy('deploy', dns='8.8.8.8')
        self.assertNotEqual(result.returncode, 0)
        self.assertEqual(trace, '')


if __name__ == '__main__':
    unittest.main()
