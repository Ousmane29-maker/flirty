<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260123130442 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE center_of_interest (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE conversation (id INT AUTO_INCREMENT NOT NULL, user1_id INT NOT NULL, user2_id INT NOT NULL, INDEX IDX_8A8E26E956AE248B (user1_id), INDEX IDX_8A8E26E9441B8B65 (user2_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE document (id INT AUTO_INCREMENT NOT NULL, path VARCHAR(255) NOT NULL, unregistered_user_id INT NOT NULL, moderator_id INT DEFAULT NULL, INDEX IDX_D8698A76D5D67D8C (unregistered_user_id), INDEX IDX_D8698A76D0AFA354 (moderator_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE message (id INT AUTO_INCREMENT NOT NULL, contenu LONGTEXT NOT NULL, sending_date DATE NOT NULL, conversation_id INT NOT NULL, author_id INT NOT NULL, INDEX IDX_B6BD307F9AC0396 (conversation_id), INDEX IDX_B6BD307FF675F31B (author_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE moderator (id INT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE mutual_like (id INT AUTO_INCREMENT NOT NULL, date DATE NOT NULL, user1_id INT NOT NULL, user2_id INT NOT NULL, INDEX IDX_CCCB66E756AE248B (user1_id), INDEX IDX_CCCB66E7441B8B65 (user2_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE person (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, pseudo VARCHAR(255) NOT NULL, dtype VARCHAR(255) NOT NULL, UNIQUE INDEX UNIQ_IDENTIFIER_EMAIL (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE picture (id INT AUTO_INCREMENT NOT NULL, path VARCHAR(255) NOT NULL, user_id INT DEFAULT NULL, INDEX IDX_16DB4F89A76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE preference (id INT AUTO_INCREMENT NOT NULL, age_min INT DEFAULT NULL, age_max INT DEFAULT NULL, gender_type VARCHAR(255) DEFAULT NULL, distance_max INT DEFAULT NULL, mail_notification TINYINT DEFAULT 0 NOT NULL, user_id INT NOT NULL, UNIQUE INDEX UNIQ_5D69B053A76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE report (id INT AUTO_INCREMENT NOT NULL, type VARCHAR(255) NOT NULL, description LONGTEXT NOT NULL, date DATE NOT NULL, moderator_id INT DEFAULT NULL, transmitter_id INT NOT NULL, concern_id INT NOT NULL, INDEX IDX_C42F7784D0AFA354 (moderator_id), INDEX IDX_C42F7784B703C510 (transmitter_id), INDEX IDX_C42F7784BC6DCCD5 (concern_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE show_interest (id INT AUTO_INCREMENT NOT NULL, from_user_id INT NOT NULL, to_user_id INT NOT NULL, INDEX IDX_555AFB882130303A (from_user_id), INDEX IDX_555AFB8829F6EE60 (to_user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE unregistered_user (id INT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE user (status VARCHAR(255) NOT NULL, gender VARCHAR(255) NOT NULL, birth_date DATE DEFAULT NULL, city VARCHAR(255) DEFAULT NULL, neighborhood VARCHAR(255) DEFAULT NULL, presentation LONGTEXT DEFAULT NULL, visible TINYINT DEFAULT 1 NOT NULL, id INT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE user_center_of_interest (user_id INT NOT NULL, center_of_interest_id INT NOT NULL, INDEX IDX_F3A1F373A76ED395 (user_id), INDEX IDX_F3A1F3736EB27FB4 (center_of_interest_id), PRIMARY KEY (user_id, center_of_interest_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL, available_at DATETIME NOT NULL, delivered_at DATETIME DEFAULT NULL, INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 (queue_name, available_at, delivered_at, id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE conversation ADD CONSTRAINT FK_8A8E26E956AE248B FOREIGN KEY (user1_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE conversation ADD CONSTRAINT FK_8A8E26E9441B8B65 FOREIGN KEY (user2_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE document ADD CONSTRAINT FK_D8698A76D5D67D8C FOREIGN KEY (unregistered_user_id) REFERENCES unregistered_user (id)');
        $this->addSql('ALTER TABLE document ADD CONSTRAINT FK_D8698A76D0AFA354 FOREIGN KEY (moderator_id) REFERENCES moderator (id)');
        $this->addSql('ALTER TABLE message ADD CONSTRAINT FK_B6BD307F9AC0396 FOREIGN KEY (conversation_id) REFERENCES conversation (id)');
        $this->addSql('ALTER TABLE message ADD CONSTRAINT FK_B6BD307FF675F31B FOREIGN KEY (author_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE moderator ADD CONSTRAINT FK_6A30B268BF396750 FOREIGN KEY (id) REFERENCES person (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE mutual_like ADD CONSTRAINT FK_CCCB66E756AE248B FOREIGN KEY (user1_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE mutual_like ADD CONSTRAINT FK_CCCB66E7441B8B65 FOREIGN KEY (user2_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE picture ADD CONSTRAINT FK_16DB4F89A76ED395 FOREIGN KEY (user_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE preference ADD CONSTRAINT FK_5D69B053A76ED395 FOREIGN KEY (user_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE report ADD CONSTRAINT FK_C42F7784D0AFA354 FOREIGN KEY (moderator_id) REFERENCES moderator (id)');
        $this->addSql('ALTER TABLE report ADD CONSTRAINT FK_C42F7784B703C510 FOREIGN KEY (transmitter_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE report ADD CONSTRAINT FK_C42F7784BC6DCCD5 FOREIGN KEY (concern_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE show_interest ADD CONSTRAINT FK_555AFB882130303A FOREIGN KEY (from_user_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE show_interest ADD CONSTRAINT FK_555AFB8829F6EE60 FOREIGN KEY (to_user_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE unregistered_user ADD CONSTRAINT FK_1C7594DFBF396750 FOREIGN KEY (id) REFERENCES person (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE user ADD CONSTRAINT FK_8D93D649BF396750 FOREIGN KEY (id) REFERENCES person (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE user_center_of_interest ADD CONSTRAINT FK_F3A1F373A76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE user_center_of_interest ADD CONSTRAINT FK_F3A1F3736EB27FB4 FOREIGN KEY (center_of_interest_id) REFERENCES center_of_interest (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE conversation DROP FOREIGN KEY FK_8A8E26E956AE248B');
        $this->addSql('ALTER TABLE conversation DROP FOREIGN KEY FK_8A8E26E9441B8B65');
        $this->addSql('ALTER TABLE document DROP FOREIGN KEY FK_D8698A76D5D67D8C');
        $this->addSql('ALTER TABLE document DROP FOREIGN KEY FK_D8698A76D0AFA354');
        $this->addSql('ALTER TABLE message DROP FOREIGN KEY FK_B6BD307F9AC0396');
        $this->addSql('ALTER TABLE message DROP FOREIGN KEY FK_B6BD307FF675F31B');
        $this->addSql('ALTER TABLE moderator DROP FOREIGN KEY FK_6A30B268BF396750');
        $this->addSql('ALTER TABLE mutual_like DROP FOREIGN KEY FK_CCCB66E756AE248B');
        $this->addSql('ALTER TABLE mutual_like DROP FOREIGN KEY FK_CCCB66E7441B8B65');
        $this->addSql('ALTER TABLE picture DROP FOREIGN KEY FK_16DB4F89A76ED395');
        $this->addSql('ALTER TABLE preference DROP FOREIGN KEY FK_5D69B053A76ED395');
        $this->addSql('ALTER TABLE report DROP FOREIGN KEY FK_C42F7784D0AFA354');
        $this->addSql('ALTER TABLE report DROP FOREIGN KEY FK_C42F7784B703C510');
        $this->addSql('ALTER TABLE report DROP FOREIGN KEY FK_C42F7784BC6DCCD5');
        $this->addSql('ALTER TABLE show_interest DROP FOREIGN KEY FK_555AFB882130303A');
        $this->addSql('ALTER TABLE show_interest DROP FOREIGN KEY FK_555AFB8829F6EE60');
        $this->addSql('ALTER TABLE unregistered_user DROP FOREIGN KEY FK_1C7594DFBF396750');
        $this->addSql('ALTER TABLE user DROP FOREIGN KEY FK_8D93D649BF396750');
        $this->addSql('ALTER TABLE user_center_of_interest DROP FOREIGN KEY FK_F3A1F373A76ED395');
        $this->addSql('ALTER TABLE user_center_of_interest DROP FOREIGN KEY FK_F3A1F3736EB27FB4');
        $this->addSql('DROP TABLE center_of_interest');
        $this->addSql('DROP TABLE conversation');
        $this->addSql('DROP TABLE document');
        $this->addSql('DROP TABLE message');
        $this->addSql('DROP TABLE moderator');
        $this->addSql('DROP TABLE mutual_like');
        $this->addSql('DROP TABLE person');
        $this->addSql('DROP TABLE picture');
        $this->addSql('DROP TABLE preference');
        $this->addSql('DROP TABLE report');
        $this->addSql('DROP TABLE show_interest');
        $this->addSql('DROP TABLE unregistered_user');
        $this->addSql('DROP TABLE user');
        $this->addSql('DROP TABLE user_center_of_interest');
        $this->addSql('DROP TABLE messenger_messages');
    }
}
