import importlib.util
import io
import json
import pathlib
import unittest

PATH = pathlib.Path(__file__).resolve().parents[1] / 'cloudflare-dns.py'
spec = importlib.util.spec_from_file_location('cloudflare_dns', PATH)
cloudflare = importlib.util.module_from_spec(spec)
spec.loader.exec_module(cloudflare)
ZONE = 'a' * 32
RECORD = 'b' * 32


class CloudflareTests(unittest.TestCase):
    def request_factory(self, records, calls):
        def request(req, timeout):
            calls.append(req)
            if req.method == 'GET':
                result = {'success': True, 'result': records, 'result_info': {'total_pages': 1}}
            else:
                result = {'success': True, 'result': {'content': json.loads(req.data)['content']}}
            return io.BytesIO(json.dumps(result).encode())
        return request

    def test_only_updates_the_existing_dns_only_a_record(self):
        calls = []
        record = {'id': RECORD, 'type': 'A', 'name': cloudflare.NAME, 'proxied': False, 'content': '1.1.1.1'}
        self.assertTrue(cloudflare.update(ZONE, '8.8.8.8', 'test-token', self.request_factory([record], calls)))
        self.assertEqual([r.method for r in calls], ['GET', 'PATCH'])
        self.assertEqual(json.loads(calls[1].data), {'content': '8.8.8.8'})

    def test_rejects_ipv6_and_proxied_records_without_writing(self):
        for records in [
            [{'id': RECORD, 'type': 'AAAA', 'name': cloudflare.NAME, 'proxied': False}],
            [{'id': RECORD, 'type': 'A', 'name': cloudflare.NAME, 'proxied': True}],
        ]:
            calls = []
            with self.assertRaises(RuntimeError):
                cloudflare.update(ZONE, '8.8.8.8', 'test-token', self.request_factory(records, calls))
            self.assertEqual([r.method for r in calls], ['GET'])

    def test_does_not_write_if_ip_is_already_correct(self):
        calls = []
        record = {'id': RECORD, 'type': 'A', 'name': cloudflare.NAME, 'proxied': False, 'content': '8.8.8.8'}
        self.assertFalse(cloudflare.update(ZONE, '8.8.8.8', 'test-token', self.request_factory([record], calls)))
        self.assertEqual([r.method for r in calls], ['GET'])


if __name__ == '__main__':
    unittest.main()
