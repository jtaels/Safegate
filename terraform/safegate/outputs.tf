output "bastion_public_ip" {
  value       = aws_instance.bastion.public_ip
  description = "Publiek adres van de bastion; kan wijzigen na heropbouw."
  sensitive   = true
}

output "bastion_private_ip" {
  value     = aws_instance.bastion.private_ip
  sensitive = true
}

output "app_private_ip" {
  value     = aws_instance.app.private_ip
  sensitive = true
}
