terraform {
  required_version = ">= 1.5.0, < 2.0.0"

  required_providers {
    aws = {
      source  = "hashicorp/aws"
      version = "~> 5.0"
    }
  }
}

variable "aws_region" {
  type        = string
  description = "Toegestane regio van het Learner Lab."
}

variable "subnet_id" {
  type        = string
  description = "Bestaand subnet in de gekozen regio."
}

variable "ami_id" {
  type        = string
  description = "AMI die in de gekozen regio en voor het instance type beschikbaar is."
}

variable "instance_type" {
  type        = string
  description = "Door het lab toegestaan EC2-instance type."
}

provider "aws" {
  region = var.aws_region
}

data "aws_subnet" "selected" {
  id = var.subnet_id
}

resource "aws_security_group" "test" {
  name_prefix = "safegate-ec2-test-"
  description = "Afgeschermde tijdelijke Safegate EC2-test"
  vpc_id      = data.aws_subnet.selected.vpc_id
}

resource "aws_instance" "test" {
  ami                         = var.ami_id
  instance_type               = var.instance_type
  subnet_id                   = data.aws_subnet.selected.id
  vpc_security_group_ids      = [aws_security_group.test.id]
  associate_public_ip_address = false

  metadata_options {
    http_tokens = "required"
  }

  root_block_device {
    encrypted             = true
    delete_on_termination = true
  }

  tags = {
    Name = "safegate-ec2-test"
  }
}
