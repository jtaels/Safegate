#!/usr/bin/env python3
"""Update only the existing DNS-only Safegate A record, using a scoped token."""
import getpass
import ipaddress
import json
import re
import sys
import urllib.error
import urllib.parse
import urllib.request

NAME = 'safegate.taelsnet.be'
API = 'https://api.cloudflare.com/client/v4'


def update(zone, address, token, request=urllib.request.urlopen):
    if not re.fullmatch(r'[0-9a-fA-F]{32}', zone):
        raise ValueError('Ongeldige Cloudflare-zone-ID.')
    address = str(ipaddress.IPv4Address(address))
    if not ipaddress.IPv4Address(address).is_global:
        raise ValueError('Een publiek IPv4-adres is vereist.')

    def call(method, path, body=None):
        req = urllib.request.Request(
            API + path,
            data=None if body is None else json.dumps(body).encode(),
            headers={'Authorization': 'Bearer ' + token, 'Content-Type': 'application/json'},
            method=method,
        )
        with request(req, timeout=20) as response:
            result = json.load(response)
        if not result.get('success'):
            raise RuntimeError('Cloudflare accepteerde het verzoek niet.')
        return result

    path = '/zones/' + zone + '/dns_records'
    query = urllib.parse.urlencode({'name.exact': NAME, 'per_page': 100})
    response = call('GET', path + '?' + query)
    info = response.get('result_info', {})
    if info.get('total_pages', 1) > 1:
        raise RuntimeError('Te veel DNS-records; controleer de zone handmatig.')
    records = response['result']
    address_records = [r for r in records if r.get('type') in ('A', 'AAAA', 'CNAME')]
    if len(address_records) != 1 or address_records[0].get('type') != 'A':
        raise RuntimeError('Verwacht precies één A-record en geen AAAA- of CNAME-record.')
    record = address_records[0]
    if record.get('name', '').lower() != NAME or record.get('proxied') is not False:
        raise RuntimeError('Het A-record moet overeenkomen en op DNS only staan.')
    if not re.fullmatch(r'[0-9a-fA-F]{32}', record.get('id', '')):
        raise RuntimeError('Ongeldige record-ID ontvangen.')
    if record.get('content') == address:
        return False
    result = call('PATCH', path + '/' + record['id'], {'content': address})
    if result.get('result', {}).get('content') != address:
        raise RuntimeError('Cloudflare bevestigde het nieuwe IP-adres niet.')
    return True


def main():
    if len(sys.argv) != 3:
        sys.exit('Gebruik: python3 cloudflare-dns.py ZONE_ID PUBLIEK_IPV4')
    token = getpass.getpass('Cloudflare API-token (wordt niet getoond): ')
    try:
        changed = update(sys.argv[1], sys.argv[2], token)
    except (ValueError, KeyError, RuntimeError, urllib.error.URLError, TimeoutError):
        sys.exit('DNS bijwerken mislukt; controleer zone, tokenrechten en record zonder de token te delen.')
    print('A-record bijgewerkt.' if changed else 'A-record stond al goed.')


if __name__ == '__main__':
    main()
