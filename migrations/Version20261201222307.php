<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261201222307 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE abonnement (id INT AUTO_INCREMENT NOT NULL, date_debut DATE NOT NULL, date_fin DATE NOT NULL, adherent_id INT NOT NULL, formule_id INT NOT NULL, INDEX IDX_351268BB25F06C53 (adherent_id), INDEX IDX_351268BB2A68F4D1 (formule_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE adherent (id INT AUTO_INCREMENT NOT NULL, numero_carte VARCHAR(30) NOT NULL, nom VARCHAR(100) NOT NULL, prenom VARCHAR(100) NOT NULL, telephone VARCHAR(20) DEFAULT NULL, actif TINYINT NOT NULL, user_id INT DEFAULT NULL, site_id INT NOT NULL, UNIQUE INDEX UNIQ_90D3F060158BD4C0 (numero_carte), UNIQUE INDEX UNIQ_90D3F060A76ED395 (user_id), INDEX IDX_90D3F060F6BD1646 (site_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE categorie (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(100) NOT NULL, slug VARCHAR(120) NOT NULL, UNIQUE INDEX UNIQ_497DD634989D9B62 (slug), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE contributeur (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(100) NOT NULL, prenom VARCHAR(100) DEFAULT NULL, biographie LONGTEXT DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE contribution (id INT AUTO_INCREMENT NOT NULL, role VARCHAR(30) NOT NULL, oeuvre_id INT NOT NULL, edition_id INT DEFAULT NULL, contributeur_id INT NOT NULL, INDEX IDX_EA351E1588194DE8 (oeuvre_id), INDEX IDX_EA351E1574281A5E (edition_id), INDEX IDX_EA351E15B903F8C2 (contributeur_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE edition (id INT AUTO_INCREMENT NOT NULL, isbn VARCHAR(20) DEFAULT NULL, editeur VARCHAR(150) DEFAULT NULL, annee_publication INT DEFAULT NULL, langue VARCHAR(50) DEFAULT NULL, nombre_pages INT DEFAULT NULL, duree_minutes INT DEFAULT NULL, couverture_url VARCHAR(500) DEFAULT NULL, oeuvre_id INT NOT NULL, UNIQUE INDEX UNIQ_A891181FCC1CF4E6 (isbn), INDEX IDX_A891181F88194DE8 (oeuvre_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE emprunt (id INT AUTO_INCREMENT NOT NULL, date_emprunt DATETIME NOT NULL, date_retour_prevue DATETIME NOT NULL, date_retour_effective DATETIME DEFAULT NULL, nb_prolongations INT NOT NULL, statut VARCHAR(20) NOT NULL, adherent_id INT NOT NULL, exemplaire_id INT NOT NULL, site_emprunt_id INT NOT NULL, INDEX IDX_364071D725F06C53 (adherent_id), INDEX IDX_364071D75843AA21 (exemplaire_id), INDEX IDX_364071D78E766051 (site_emprunt_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE exemplaire (id INT AUTO_INCREMENT NOT NULL, code_barres VARCHAR(30) NOT NULL, statut VARCHAR(20) NOT NULL, etat_physique VARCHAR(20) NOT NULL, date_acquisition DATE NOT NULL, edition_id INT NOT NULL, site_id INT NOT NULL, UNIQUE INDEX UNIQ_5EF83C9268EF62E0 (code_barres), INDEX IDX_5EF83C9274281A5E (edition_id), INDEX IDX_5EF83C92F6BD1646 (site_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE formule_abonnement (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(100) NOT NULL, max_emprunts_simultanes INT NOT NULL, duree_emprunt_jours INT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE oeuvre (id INT AUTO_INCREMENT NOT NULL, titre VARCHAR(255) NOT NULL, type VARCHAR(20) NOT NULL, synopsis LONGTEXT DEFAULT NULL, langue_originale VARCHAR(100) DEFAULT NULL, annee_creation INT DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE oeuvre_categorie (oeuvre_id INT NOT NULL, categorie_id INT NOT NULL, INDEX IDX_50ED1EBF88194DE8 (oeuvre_id), INDEX IDX_50ED1EBFBCF5E72D (categorie_id), PRIMARY KEY (oeuvre_id, categorie_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE penalite (id INT AUTO_INCREMENT NOT NULL, motif VARCHAR(30) NOT NULL, montant NUMERIC(10, 2) NOT NULL, date_creation DATETIME NOT NULL, emprunt_id INT NOT NULL, INDEX IDX_C62D8C5DAE7FEF94 (emprunt_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE reservation (id INT AUTO_INCREMENT NOT NULL, date_reservation DATETIME NOT NULL, date_mise_de_cote DATETIME DEFAULT NULL, date_expiration_retrait DATETIME DEFAULT NULL, statut VARCHAR(20) NOT NULL, adherent_id INT NOT NULL, edition_id INT NOT NULL, site_retrait_id INT NOT NULL, exemplaire_attribue_id INT DEFAULT NULL, INDEX IDX_42C8495525F06C53 (adherent_id), INDEX IDX_42C8495574281A5E (edition_id), INDEX IDX_42C849555EF1CABF (site_retrait_id), INDEX IDX_42C84955FCBF2B26 (exemplaire_attribue_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE site (id INT AUTO_INCREMENT NOT NULL, code VARCHAR(30) NOT NULL, nom VARCHAR(100) NOT NULL, adresse VARCHAR(255) DEFAULT NULL, telephone VARCHAR(20) DEFAULT NULL, UNIQUE INDEX UNIQ_694309E477153098 (code), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE transfert (id INT AUTO_INCREMENT NOT NULL, date_demande DATETIME NOT NULL, date_expedition DATETIME DEFAULT NULL, date_reception DATETIME DEFAULT NULL, statut VARCHAR(20) NOT NULL, exemplaire_id INT NOT NULL, site_source_id INT NOT NULL, site_destination_id INT NOT NULL, reservation_liee_id INT DEFAULT NULL, INDEX IDX_1E4EACBB5843AA21 (exemplaire_id), INDEX IDX_1E4EACBBF3366A14 (site_source_id), INDEX IDX_1E4EACBBC03AB848 (site_destination_id), INDEX IDX_1E4EACBB5D3EFFD6 (reservation_liee_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE user (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, UNIQUE INDEX UNIQ_IDENTIFIER_EMAIL (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE abonnement ADD CONSTRAINT FK_351268BB25F06C53 FOREIGN KEY (adherent_id) REFERENCES adherent (id)');
        $this->addSql('ALTER TABLE abonnement ADD CONSTRAINT FK_351268BB2A68F4D1 FOREIGN KEY (formule_id) REFERENCES formule_abonnement (id)');
        $this->addSql('ALTER TABLE adherent ADD CONSTRAINT FK_90D3F060A76ED395 FOREIGN KEY (user_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE adherent ADD CONSTRAINT FK_90D3F060F6BD1646 FOREIGN KEY (site_id) REFERENCES site (id)');
        $this->addSql('ALTER TABLE contribution ADD CONSTRAINT FK_EA351E1588194DE8 FOREIGN KEY (oeuvre_id) REFERENCES oeuvre (id)');
        $this->addSql('ALTER TABLE contribution ADD CONSTRAINT FK_EA351E1574281A5E FOREIGN KEY (edition_id) REFERENCES edition (id)');
        $this->addSql('ALTER TABLE contribution ADD CONSTRAINT FK_EA351E15B903F8C2 FOREIGN KEY (contributeur_id) REFERENCES contributeur (id)');
        $this->addSql('ALTER TABLE edition ADD CONSTRAINT FK_A891181F88194DE8 FOREIGN KEY (oeuvre_id) REFERENCES oeuvre (id)');
        $this->addSql('ALTER TABLE emprunt ADD CONSTRAINT FK_364071D725F06C53 FOREIGN KEY (adherent_id) REFERENCES adherent (id)');
        $this->addSql('ALTER TABLE emprunt ADD CONSTRAINT FK_364071D75843AA21 FOREIGN KEY (exemplaire_id) REFERENCES exemplaire (id)');
        $this->addSql('ALTER TABLE emprunt ADD CONSTRAINT FK_364071D78E766051 FOREIGN KEY (site_emprunt_id) REFERENCES site (id)');
        $this->addSql('ALTER TABLE exemplaire ADD CONSTRAINT FK_5EF83C9274281A5E FOREIGN KEY (edition_id) REFERENCES edition (id)');
        $this->addSql('ALTER TABLE exemplaire ADD CONSTRAINT FK_5EF83C92F6BD1646 FOREIGN KEY (site_id) REFERENCES site (id)');
        $this->addSql('ALTER TABLE oeuvre_categorie ADD CONSTRAINT FK_50ED1EBF88194DE8 FOREIGN KEY (oeuvre_id) REFERENCES oeuvre (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE oeuvre_categorie ADD CONSTRAINT FK_50ED1EBFBCF5E72D FOREIGN KEY (categorie_id) REFERENCES categorie (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE penalite ADD CONSTRAINT FK_C62D8C5DAE7FEF94 FOREIGN KEY (emprunt_id) REFERENCES emprunt (id)');
        $this->addSql('ALTER TABLE reservation ADD CONSTRAINT FK_42C8495525F06C53 FOREIGN KEY (adherent_id) REFERENCES adherent (id)');
        $this->addSql('ALTER TABLE reservation ADD CONSTRAINT FK_42C8495574281A5E FOREIGN KEY (edition_id) REFERENCES edition (id)');
        $this->addSql('ALTER TABLE reservation ADD CONSTRAINT FK_42C849555EF1CABF FOREIGN KEY (site_retrait_id) REFERENCES site (id)');
        $this->addSql('ALTER TABLE reservation ADD CONSTRAINT FK_42C84955FCBF2B26 FOREIGN KEY (exemplaire_attribue_id) REFERENCES exemplaire (id)');
        $this->addSql('ALTER TABLE transfert ADD CONSTRAINT FK_1E4EACBB5843AA21 FOREIGN KEY (exemplaire_id) REFERENCES exemplaire (id)');
        $this->addSql('ALTER TABLE transfert ADD CONSTRAINT FK_1E4EACBBF3366A14 FOREIGN KEY (site_source_id) REFERENCES site (id)');
        $this->addSql('ALTER TABLE transfert ADD CONSTRAINT FK_1E4EACBBC03AB848 FOREIGN KEY (site_destination_id) REFERENCES site (id)');
        $this->addSql('ALTER TABLE transfert ADD CONSTRAINT FK_1E4EACBB5D3EFFD6 FOREIGN KEY (reservation_liee_id) REFERENCES reservation (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE abonnement DROP FOREIGN KEY FK_351268BB25F06C53');
        $this->addSql('ALTER TABLE abonnement DROP FOREIGN KEY FK_351268BB2A68F4D1');
        $this->addSql('ALTER TABLE adherent DROP FOREIGN KEY FK_90D3F060A76ED395');
        $this->addSql('ALTER TABLE adherent DROP FOREIGN KEY FK_90D3F060F6BD1646');
        $this->addSql('ALTER TABLE contribution DROP FOREIGN KEY FK_EA351E1588194DE8');
        $this->addSql('ALTER TABLE contribution DROP FOREIGN KEY FK_EA351E1574281A5E');
        $this->addSql('ALTER TABLE contribution DROP FOREIGN KEY FK_EA351E15B903F8C2');
        $this->addSql('ALTER TABLE edition DROP FOREIGN KEY FK_A891181F88194DE8');
        $this->addSql('ALTER TABLE emprunt DROP FOREIGN KEY FK_364071D725F06C53');
        $this->addSql('ALTER TABLE emprunt DROP FOREIGN KEY FK_364071D75843AA21');
        $this->addSql('ALTER TABLE emprunt DROP FOREIGN KEY FK_364071D78E766051');
        $this->addSql('ALTER TABLE exemplaire DROP FOREIGN KEY FK_5EF83C9274281A5E');
        $this->addSql('ALTER TABLE exemplaire DROP FOREIGN KEY FK_5EF83C92F6BD1646');
        $this->addSql('ALTER TABLE oeuvre_categorie DROP FOREIGN KEY FK_50ED1EBF88194DE8');
        $this->addSql('ALTER TABLE oeuvre_categorie DROP FOREIGN KEY FK_50ED1EBFBCF5E72D');
        $this->addSql('ALTER TABLE penalite DROP FOREIGN KEY FK_C62D8C5DAE7FEF94');
        $this->addSql('ALTER TABLE reservation DROP FOREIGN KEY FK_42C8495525F06C53');
        $this->addSql('ALTER TABLE reservation DROP FOREIGN KEY FK_42C8495574281A5E');
        $this->addSql('ALTER TABLE reservation DROP FOREIGN KEY FK_42C849555EF1CABF');
        $this->addSql('ALTER TABLE reservation DROP FOREIGN KEY FK_42C84955FCBF2B26');
        $this->addSql('ALTER TABLE transfert DROP FOREIGN KEY FK_1E4EACBB5843AA21');
        $this->addSql('ALTER TABLE transfert DROP FOREIGN KEY FK_1E4EACBBF3366A14');
        $this->addSql('ALTER TABLE transfert DROP FOREIGN KEY FK_1E4EACBBC03AB848');
        $this->addSql('ALTER TABLE transfert DROP FOREIGN KEY FK_1E4EACBB5D3EFFD6');
        $this->addSql('DROP TABLE abonnement');
        $this->addSql('DROP TABLE adherent');
        $this->addSql('DROP TABLE categorie');
        $this->addSql('DROP TABLE contributeur');
        $this->addSql('DROP TABLE contribution');
        $this->addSql('DROP TABLE edition');
        $this->addSql('DROP TABLE emprunt');
        $this->addSql('DROP TABLE exemplaire');
        $this->addSql('DROP TABLE formule_abonnement');
        $this->addSql('DROP TABLE oeuvre');
        $this->addSql('DROP TABLE oeuvre_categorie');
        $this->addSql('DROP TABLE penalite');
        $this->addSql('DROP TABLE reservation');
        $this->addSql('DROP TABLE site');
        $this->addSql('DROP TABLE transfert');
        $this->addSql('DROP TABLE user');
    }
}
