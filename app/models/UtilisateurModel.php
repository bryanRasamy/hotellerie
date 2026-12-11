<?php
    namespace app\models;

    use Flight;

    class UtilisateurModel{
        private $db;

        public function __construct($db){
            $this->db = $db;
        }

        public function emailexiste($email){
            $stmt=$this->db->prepare("SELECT COUNT(*) AS total FROM utilisateur WHERE email = ?");
            $stmt->execute([$email]);

            return $stmt->fetch()['total'] > 0;
        }

        public function emailexistepourautreutilisateur($email, $id){
            $stmt=$this->db->prepare("SELECT COUNT(*) AS total FROM utilisateur WHERE email = ? AND id <> ?");
            $stmt->execute([$email, $id]);

            return $stmt->fetch()['total'] > 0;
        }

        public function getutilisateurparemail($email){
            $stmt=$this->db->prepare("
                SELECT u.*, r.code AS role_code, r.libelle AS role_libelle, r.niveau AS role_niveau,
                       (u.bloque_jusqu_a IS NOT NULL AND u.bloque_jusqu_a > datetime('now')) AS bloque
                FROM utilisateur u
                JOIN role r ON r.id = u.id_role
                WHERE u.email = ?
            ");
            $stmt->execute([$email]);

            return $stmt->fetch();
        }

        public function getutilisateurparid($id){
            $stmt=$this->db->prepare("
                SELECT u.id, u.nom, u.prenom, u.email, u.telephone, u.email_verifie_le,
                       u.mot_de_passe_modifie_le, u.actif,
                       r.code AS role_code, r.libelle AS role_libelle, r.niveau AS role_niveau
                FROM utilisateur u
                JOIN role r ON r.id = u.id_role
                WHERE u.id = ?
            ");
            $stmt->execute([$id]);

            return $stmt->fetch();
        }

        public function verifiermotdepasse($id, $motdepasse){
            $stmt=$this->db->prepare("SELECT mot_de_passe FROM utilisateur WHERE id = ?");
            $stmt->execute([$id]);
            $compte=$stmt->fetch();

            return $compte && password_verify($motdepasse, $compte['mot_de_passe']);
        }

        public function modifierprofil($id, $nom, $prenom, $telephone){
            $stmt=$this->db->prepare("
                UPDATE utilisateur
                SET nom = ?, prenom = ?, telephone = ?, modifie_le = datetime('now')
                WHERE id = ?
            ");
            $stmt->execute([$nom, $prenom, $telephone, $id]);
        }

        public function modifieremail($id, $email){
            $stmt=$this->db->prepare("
                UPDATE utilisateur
                SET email = ?, email_verifie_le = NULL, modifie_le = datetime('now')
                WHERE id = ?
            ");
            $stmt->execute([$email, $id]);
        }

        public function inserer($nom, $prenom, $email, $motdepasse){
            $stmt=$this->db->prepare("
                INSERT INTO utilisateur (id_role, nom, prenom, email, mot_de_passe, actif, mot_de_passe_modifie_le)
                VALUES ((SELECT id FROM role WHERE code = 'utilisateur'), ?, ?, ?, ?, 0, datetime('now'))
            ");
            $stmt->execute([$nom, $prenom, $email, password_hash($motdepasse, PASSWORD_DEFAULT)]);

            return $this->db->lastInsertId();
        }

        public function enregistrerechec($id, $maxtentatives, $minutesblocage){
            $stmt=$this->db->prepare("UPDATE utilisateur SET tentatives_echouees = tentatives_echouees + 1 WHERE id = ?");
            $stmt->execute([$id]);

            $stmt=$this->db->prepare("
                UPDATE utilisateur SET tentatives_echouees = 0, bloque_jusqu_a = datetime('now', ?)
                WHERE id = ? AND tentatives_echouees >= ?
            ");
            $stmt->execute(['+' . (int) $minutesblocage . ' minutes', $id, $maxtentatives]);

            return $stmt->rowCount() > 0;
        }

        public function enregistrerconnexion($id){
            $stmt=$this->db->prepare("
                UPDATE utilisateur SET tentatives_echouees = 0, bloque_jusqu_a = NULL, derniere_connexion = datetime('now')
                WHERE id = ?
            ");
            $stmt->execute([$id]);
        }

        public function changermotdepasse($id, $motdepasse){
            $stmt=$this->db->prepare("
                UPDATE utilisateur SET mot_de_passe = ?, mot_de_passe_modifie_le = datetime('now'), modifie_le = datetime('now'),
                       tentatives_echouees = 0, bloque_jusqu_a = NULL
                WHERE id = ?
            ");
            $stmt->execute([password_hash($motdepasse, PASSWORD_DEFAULT), $id]);
        }
    }
