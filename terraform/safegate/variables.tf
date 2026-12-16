variable "aws_region" {
  type    = string
  default = "us-east-1"
}

variable "aws_account_id" {
  type        = string
  description = "12-cijferige ID van de bedoelde Learner Lab-account."
  sensitive   = true
  validation {
    condition     = can(regex("^[0-9]{12}$", var.aws_account_id))
    error_message = "Geef een AWS-account-ID van 12 cijfers op."
  }
}

variable "availability_zone" {
  type        = string
  description = "Beschikbare zone in de gekozen regio, bijvoorbeeld us-east-1a."
}

variable "ami_id" {
  type        = string
  description = "Gecontroleerde, compatibele AMI in de gekozen regio."
}

variable "instance_type" {
  type        = string
  description = "Door het lab toegestaan instance type, compatibel met de AMI."
}

variable "key_pair_name" {
  type        = string
  description = "Naam van een bestaand EC2-keypair in de gekozen regio."
  default     = "vockey"
}

variable "admin_ipv4_cidrs" {
  type        = list(string)
  description = "Publieke beheeradressen als IPv4 /32-CIDR's, of tijdelijk 0.0.0.0/0 voor het lab."
  validation {
    condition     = length(var.admin_ipv4_cidrs) > 0 && alltrue([for cidr in var.admin_ipv4_cidrs : can(cidrnetmask(cidr)) && (can(regex("/32$", cidr)) || cidr == "0.0.0.0/0")])
    error_message = "Geef geldige IPv4-adressen met /32 op, of tijdelijk 0.0.0.0/0."
  }
}

variable "root_volume_size_gib" {
  type        = number
  description = "Grootte van elke versleutelde gp3-rootschijf; moet minimaal de AMI-grootte zijn."
  default     = 20
  validation {
    condition     = var.root_volume_size_gib >= 8 && floor(var.root_volume_size_gib) == var.root_volume_size_gib
    error_message = "Geef een geheel aantal GiB van minstens 8 op."
  }
}
