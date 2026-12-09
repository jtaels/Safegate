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
  description = "Een regio die in het eigen Learner Lab is toegestaan."
  type        = string

  validation {
    condition     = length(trimspace(var.aws_region)) > 0
    error_message = "Geef een toegestane AWS-regio op."
  }
}

provider "aws" {
  region = var.aws_region
}

data "aws_caller_identity" "current" {}

data "aws_vpcs" "visible" {}

output "aws_account_id" {
  description = "Account waarin de tijdelijke labcredentials werken; behandel dit als interne informatie."
  value       = data.aws_caller_identity.current.account_id
  sensitive   = true
}

output "visible_vpc_count" {
  description = "Aantal VPC's dat met deze credentials in de gekozen regio zichtbaar is."
  value       = length(data.aws_vpcs.visible.ids)
}
