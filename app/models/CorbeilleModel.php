<?php
    namespace app\models;

    use Flight;

    class CorbeilleModel{
        private $db;

        public function __construct($db){
            $this->db = $db;
        }

        private function conditions($filtres, $avecentite = true){
            $where=['1 = 1'];
            $params=[];
            if ($avecentite && $filtres['entite'] !== '') {
                $where[]='entite = ?';
                $params[]=$filtres['entite'];
            }
            if ($filtres['q'] !== '') {
                $where[]='(libelle LIKE ? OR complement LIKE ?)';
                array_push($params, '%' . $filtres['q'] . '%', '%' . $filtres['q'] . '%');
            }
            return [implode(' AND ', $where), $params];
        }

        public function lister($filtres, $sens){
            [$where, $params]=$this->conditions($filtres);
            $sens=$sens === 'asc' ? 'ASC' : 'DESC';
            $stmt=$this->db->prepare("
                SELECT *
                FROM v_corbeille
                WHERE $where
                ORDER BY supprime_le $sens, entite ASC, id DESC
            ");
            $stmt->execute($params);

            return $stmt->fetchAll();
        }

        public function compterparentite($filtres){
            [$where, $params]=$this->conditions($filtres, false);
            $stmt=$this->db->prepare("SELECT entite, COUNT(*) AS total FROM v_corbeille WHERE $where GROUP BY entite");
            $stmt->execute($params);

            return array_column($stmt->fetchAll(), 'total', 'entite');
        }
    }
