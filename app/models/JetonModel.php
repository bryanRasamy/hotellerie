<?php
    namespace app\models;

    use Flight;

    class JetonModel{
        private $db;

        public function __construct($db){
            $this->db = $db;
        }

        public function creer($id_utilisateur, $type, $minutes, $email_cible = null){
            $jeton=bin2hex(random_bytes(32));

            $stmt=$this->db->prepare("
                INSERT INTO jeton (id_utilisateur, type, jeton_hash, email_cible, expire_le)
                VALUES (?, ?, ?, ?, datetime('now', ?))
            ");
            $stmt->execute([$id_utilisateur, $type, hash('sha256', $jeton), $email_cible, '+' . (int) $minutes . ' minutes']);

            return $jeton;
        }

        public function compterrecents($id_utilisateur, $type, $minutes){
            $stmt=$this->db->prepare("SELECT COUNT(*) FROM jeton WHERE id_utilisateur = ? AND type = ? AND cree_le > datetime('now', ?)");
            $stmt->execute([$id_utilisateur, $type, '-' . (int) $minutes . ' minutes']);

            return (int) $stmt->fetchColumn();
        }

        public function getjetonvalide($jeton, $type){
            $stmt=$this->db->prepare("
                SELECT j.id, j.id_utilisateur, u.email, datetime(j.expire_le, 'localtime') AS expire_le_local
                FROM jeton j
                JOIN utilisateur u ON u.id = j.id_utilisateur
                WHERE j.jeton_hash = ? AND j.type = ? AND j.utilise_le IS NULL AND j.expire_le > datetime('now') AND u.actif = 1
            ");
            $stmt->execute([hash('sha256', (string) $jeton), $type]);

            return $stmt->fetch();
        }

        public function utiliser($id){
            $stmt=$this->db->prepare("UPDATE jeton SET utilise_le = datetime('now') WHERE id = ?");
            $stmt->execute([$id]);
        }

        public function invaliderjetons($id_utilisateur, $type){
            $stmt=$this->db->prepare("UPDATE jeton SET utilise_le = datetime('now') WHERE id_utilisateur = ? AND type = ? AND utilise_le IS NULL");
            $stmt->execute([$id_utilisateur, $type]);
        }
    }
