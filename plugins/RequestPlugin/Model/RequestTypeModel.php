<?php
namespace Kanboard\Plugin\RequestPlugin\Model;
use Kanboard\Core\Base;

class RequestTypeModel extends Base
{
    const TABLE = 'request_types';
    const TABLE_DIM = 'request_score_dimensions';
    const TABLE_LEVEL = 'request_score_levels';

    public function getActiveTypes()
    {
        return $this->db->table(self::TABLE)->eq('is_active', 1)->asc('sort_order')->findAll();
    }

    public function getByCode($code)
    {
        return $this->db->table(self::TABLE)->eq('code', $code)->findOne();
    }

    public function getDimensions($typeCode)
    {
        return $this->db->table(self::TABLE_DIM)
            ->eq('type_code', $typeCode)->eq('is_active', 1)->asc('sort_order')->findAll();
    }

    public function getLevels()
    {
        return $this->db->table(self::TABLE_LEVEL)->asc('sort_order')->findAll();
    }

    /**
     * contribution = dimension_weight * (level_coeff / max_coeff)
     * Sum of contributions ≈ 0..100
     */
    public function computeScore(array $dimensions, array $levels, array $selected)
    {
        $maxCoeff = 0.0;
        $levelMap = array();
        foreach ($levels as $lv) {
            $levelMap[$lv['code']] = (float) $lv['coefficient'];
            if ((float)$lv['coefficient'] > $maxCoeff) {
                $maxCoeff = (float) $lv['coefficient'];
            }
        }
        if ($maxCoeff <= 0) {
            $maxCoeff = 1.0;
        }

        $rows = array();
        $total = 0.0;
        foreach ($dimensions as $dim) {
            $code = $dim['code'];
            if (empty($selected[$code])) {
                continue;
            }
            $levelCode = $selected[$code];
            $coeff = isset($levelMap[$levelCode]) ? $levelMap[$levelCode] : 0.0;
            $weight = (float) $dim['weight'];
            $contribution = round($weight * ($coeff / $maxCoeff), 2);
            $total += $contribution;
            $rows[] = array(
                'dimension_code' => $code,
                'level_code' => $levelCode,
                'dimension_weight' => $weight,
                'level_coefficient' => $coeff,
                'contribution' => $contribution,
            );
        }
        return array('total' => round($total, 2), 'rows' => $rows);
    }
}
