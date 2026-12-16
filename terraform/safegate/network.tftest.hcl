mock_provider "aws" {}

variables {
  aws_account_id    = "123456789012"
  availability_zone = "us-east-1a"
  ami_id            = "ami-0123456789abcdef0"
  instance_type     = "t3.micro"
  key_pair_name     = "example"
  admin_ipv4_cidrs  = ["203.0.113.10/32"]
}

run "private_network_and_access" {
  command = apply

  assert {
    condition     = aws_instance.app.associate_public_ip_address == false && aws_instance.bastion.associate_public_ip_address == true
    error_message = "Alleen de bastion mag een publiek IP krijgen."
  }
  assert {
    condition     = aws_instance.app.private_ip == "10.42.2.10" && aws_instance.bastion.private_ip == "10.42.1.10"
    error_message = "De serveradressen moeten overeenkomen met het adresplan."
  }
  assert {
    condition     = one(aws_route_table.private.route).nat_gateway_id == aws_nat_gateway.main.id
    error_message = "De private standaardroute moet naar de NAT-gateway verwijzen."
  }
  assert {
    condition     = aws_vpc_security_group_ingress_rule.app_ssh.referenced_security_group_id == aws_security_group.bastion.id && aws_vpc_security_group_ingress_rule.app_web.referenced_security_group_id == aws_security_group.bastion.id
    error_message = "De appserver mag SSH en HTTP alleen vanaf de bastion-security-group ontvangen."
  }
}

run "temporary_open_ssh" {
  command = plan
  variables {
    admin_ipv4_cidrs = ["0.0.0.0/0"]
  }
  assert {
    condition     = contains(one([for rule in aws_security_group.bastion.ingress : rule if rule.from_port == 22]).cidr_blocks, "0.0.0.0/0")
    error_message = "De tijdelijke labinstelling moet SSH vanaf IPv4 toestaan."
  }
}

run "reject_other_ranges" {
  command = plan
  variables {
    admin_ipv4_cidrs = ["203.0.113.0/24"]
  }
  expect_failures = [var.admin_ipv4_cidrs]
}
