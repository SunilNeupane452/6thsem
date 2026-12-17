<?php

class RecommendationEngine {
    private $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    
    public function getUserPreferences($userId) {
        if (!$userId) {
            return $this->getDefaultPreferences();
        }

        $stmt = $this->pdo->prepare("SELECT * FROM user_preferences WHERE user_id = ?");
        $stmt->execute([$userId]);
        $pref = $stmt->fetch();

        if (!$pref) {
            return $this->getDefaultPreferences();
        }

        return $pref;
    }

    
    public function getDefaultPreferences() {
        return [
            'preferred_location' => '',
            'min_budget' => 5000,
            'max_budget' => 35000,
            'preferred_type' => 'Any',
            'preferred_bedrooms' => 2,
            'preferred_bathrooms' => 1,
            'min_size_sqft' => 400,
            'furnishing' => 'Any',
            'weight_budget' => 5,
            'weight_location' => 5,
            'weight_rooms' => 4,
            'weight_amenities' => 4,
            'req_wifi' => 1,
            'req_parking' => 1,
            'req_water' => 1,
            'req_kitchen' => 1,
            'req_ac' => 0,
            'req_security' => 0,
            'req_balcony' => 0
        ];
    }

    
    public function getRecommendations($pref, $limit = 12, $algorithm = 'cosine') {
        
        $stmt = $this->pdo->prepare("
            SELECT p.*, u.full_name as owner_name, u.phone as owner_phone, u.email as owner_email,
                   COALESCE(AVG(r.rating), 0) as avg_rating,
                   COUNT(r.id) as review_count
            FROM properties p
            JOIN users u ON p.owner_id = u.id
            LEFT JOIN reviews r ON p.id = r.property_id AND r.status = 'approved'
            WHERE p.status = 'available' AND p.approval_status = 'approved'
            GROUP BY p.id
        ");
        $stmt->execute();
        $properties = $stmt->fetchAll();

        if (empty($properties)) {
            return [];
        }

        $scoredProperties = [];

        foreach ($properties as $property) {
            if ($algorithm === 'knn') {
                $scoreData = $this->calculateKNNMatch($pref, $property);
            } elseif ($algorithm === 'weighted') {
                $scoreData = $this->calculateWeightedMatch($pref, $property);
            } else {
                $scoreData = $this->calculateCosineSimilarityMatch($pref, $property);
                $algorithm = 'cosine';
            }

            $property['match_score'] = round($scoreData['score']);
            $property['match_badge'] = $this->getMatchBadge($property['match_score']);
            $property['breakdown'] = $scoreData['breakdown'];
            $property['algorithm_used'] = $algorithm;

            $scoredProperties[] = $property;
        }

        
        usort($scoredProperties, function ($a, $b) {
            if ($b['match_score'] === $a['match_score']) {
                return $b['avg_rating'] <=> $a['avg_rating'];
            }
            return $b['match_score'] <=> $a['match_score'];
        });

        return array_slice($scoredProperties, 0, $limit);
    }

    
    public function calculateWeightedMatch($pref, $prop) {
        $breakdown = [];

        
        $rent = (float)$prop['rent_price'];
        $minB = (float)($pref['min_budget'] ?? 0);
        $maxB = (float)($pref['max_budget'] ?? 50000);
        if ($maxB <= 0) $maxB = 50000;

        if ($rent >= $minB && $rent <= $maxB) {
            $budgetScore = 100;
            $budgetNote = "Perfect fit within your budget range";
        } elseif ($rent < $minB) {
            
            $budgetScore = 95;
            $budgetNote = "More affordable than requested min budget";
        } else {
            
            $overage = $rent - $maxB;
            $allowedBuffer = $maxB * 0.40; 
            $budgetScore = max(0, 100 - ($overage / $allowedBuffer) * 100);
            $budgetNote = "Exceeds desired budget by " . number_format($overage);
        }
        $breakdown['budget'] = [
            'name' => 'Budget Fit',
            'score' => round($budgetScore),
            'note' => $budgetNote
        ];

        
        $targetLoc = trim(strtolower($pref['preferred_location'] ?? ''));
        $propCity = strtolower($prop['city'] ?? '');
        $propAddr = strtolower($prop['address'] ?? '');

        if (empty($targetLoc)) {
            $locationScore = 85; 
            $locationNote = "No specific location restricted";
        } else {
            if (strpos($propCity, $targetLoc) !== false || strpos($propAddr, $targetLoc) !== false) {
                $locationScore = 100;
                $locationNote = "Direct match with preferred location";
            } elseif (strpos($targetLoc, $propCity) !== false) {
                $locationScore = 95;
                $locationNote = "Located in target city";
            } else {
                
                similar_text($targetLoc, $propCity, $percent1);
                similar_text($targetLoc, $propAddr, $percent2);
                $sim = max($percent1, $percent2);
                $locationScore = max(10, $sim);
                $locationNote = ($locationScore >= 70) ? "Nearby/similar area" : "Different locality";
            }
        }
        $breakdown['location'] = [
            'name' => 'Location Proximity',
            'score' => round($locationScore),
            'note' => $locationNote
        ];

        
        $reqBed = max(1, (int)($pref['preferred_bedrooms'] ?? 1));
        $propBed = (int)($prop['bedrooms'] ?? 1);
        $bedDiff = abs($propBed - $reqBed);
        $bedScore = max(0, 100 - ($bedDiff * 30));

        $reqBath = max(1, (int)($pref['preferred_bathrooms'] ?? 1));
        $propBath = (int)($prop['bathrooms'] ?? 1);
        $bathDiff = abs($propBath - $reqBath);
        $bathScore = max(0, 100 - ($bathDiff * 25));

        $roomsScore = ($bedScore * 0.65) + ($bathScore * 0.35);
        $breakdown['rooms'] = [
            'name' => 'Rooms & Capacity',
            'score' => round($roomsScore),
            'note' => "{$propBed} Bed, {$propBath} Bath (Requested: {$reqBed} Bed, {$reqBath} Bath)"
        ];

        
        $typePref = $pref['preferred_type'] ?? 'Any';
        $furnPref = $pref['furnishing'] ?? 'Any';

        if ($typePref === 'Any' || strcasecmp($typePref, $prop['property_type']) === 0) {
            $typeScore = 100;
        } elseif (($typePref === 'Apartment' && $prop['property_type'] === 'Flat') ||
                  ($typePref === 'Flat' && $prop['property_type'] === 'Apartment')) {
            $typeScore = 85;
        } else {
            $typeScore = 40;
        }

        if ($furnPref === 'Any' || strcasecmp($furnPref, $prop['furnishing']) === 0) {
            $furnScore = 100;
        } elseif ($prop['furnishing'] === 'Semi-Furnished') {
            $furnScore = 75;
        } else {
            $furnScore = 50;
        }

        $propertyFitScore = ($typeScore * 0.6) + ($furnScore * 0.4);
        $breakdown['property_type'] = [
            'name' => 'Type & Furnishing',
            'score' => round($propertyFitScore),
            'note' => "{$prop['property_type']} ({$prop['furnishing']})"
        ];

        
        $amenityKeys = [
            'req_wifi' => 'has_wifi',
            'req_parking' => 'has_parking',
            'req_water' => 'has_water_supply',
            'req_kitchen' => 'has_kitchen',
            'req_ac' => 'has_ac',
            'req_security' => 'has_security',
            'req_balcony' => 'has_balcony'
        ];

        $totalReq = 0;
        $matchedReq = 0;
        $bonus = 0;

        foreach ($amenityKeys as $reqKey => $propKey) {
            $isRequired = !empty($pref[$reqKey]);
            $isAvailable = !empty($prop[$propKey]);

            if ($isRequired) {
                $totalReq++;
                if ($isAvailable) {
                    $matchedReq++;
                }
            } else {
                if ($isAvailable) {
                    $bonus += 2; 
                }
            }
        }

        if ($totalReq === 0) {
            
            $amenitiesScore = 80 + min(20, $bonus);
            $amenityNote = "Standard amenities provided";
        } else {
            $ratio = ($matchedReq / $totalReq);
            $amenitiesScore = min(100, ($ratio * 90) + $bonus);
            $amenityNote = "{$matchedReq} of {$totalReq} priority amenities matched";
        }

        $breakdown['amenities'] = [
            'name' => 'Amenities Match',
            'score' => round($amenitiesScore),
            'note' => $amenityNote
        ];

        
        $wBudget = (int)($pref['weight_budget'] ?? 5);
        $wLocation = (int)($pref['weight_location'] ?? 5);
        $wRooms = (int)($pref['weight_rooms'] ?? 4);
        $wAmenities = (int)($pref['weight_amenities'] ?? 4);
        $wType = 3;

        $totalWeight = $wBudget + $wLocation + $wRooms + $wAmenities + $wType;

        $overallScore = (
            ($budgetScore * $wBudget) +
            ($locationScore * $wLocation) +
            ($roomsScore * $wRooms) +
            ($amenitiesScore * $wAmenities) +
            ($propertyFitScore * $wType)
        ) / $totalWeight;

        
        $overallScore = max(10, min(99, $overallScore));

        return [
            'score' => $overallScore,
            'breakdown' => $breakdown
        ];
    }

    
    public function calculateKNNMatch($pref, $prop) {
        
        $maxNormRent = 100000;
        $maxNormSize = 3000;

        
        $u_rent = min(1.0, ((float)($pref['max_budget'] ?? 30000)) / $maxNormRent);
        $u_bed = (int)($pref['preferred_bedrooms'] ?? 2) / 5.0;
        $u_bath = (int)($pref['preferred_bathrooms'] ?? 1) / 4.0;
        $u_size = min(1.0, ((int)($pref['min_size_sqft'] ?? 500)) / $maxNormSize);

        
        $p_rent = min(1.0, ((float)$prop['rent_price']) / $maxNormRent);
        $p_bed = (int)$prop['bedrooms'] / 5.0;
        $p_bath = (int)$prop['bathrooms'] / 4.0;
        $p_size = min(1.0, ((int)$prop['size_sqft']) / $maxNormSize);

        
        $w = [
            'rent' => 0.35,
            'bed' => 0.20,
            'bath' => 0.15,
            'size' => 0.10,
            'amenities' => 0.20
        ];

        
        $amenityKeys = ['wifi' => 'has_wifi', 'parking' => 'has_parking', 'water' => 'has_water_supply', 'kitchen' => 'has_kitchen', 'ac' => 'has_ac', 'security' => 'has_security', 'balcony' => 'has_balcony'];
        $diffSum = 0;
        foreach ($amenityKeys as $k => $col) {
            $prefVal = !empty($pref['req_' . $k]) ? 1 : 0;
            $propVal = !empty($prop[$col]) ? 1 : 0;
            if ($prefVal == 1 && $propVal == 0) {
                $diffSum += 1.0; 
            } elseif ($prefVal == 1 && $propVal == 1) {
                $diffSum += 0.0;
            } else {
                $diffSum += 0.2;
            }
        }
        $amenityDist = $diffSum / count($amenityKeys);

        
        $sqDist = (
            $w['rent'] * pow($u_rent - $p_rent, 2) +
            $w['bed'] * pow($u_bed - $p_bed, 2) +
            $w['bath'] * pow($u_bath - $p_bath, 2) +
            $w['size'] * pow($u_size - $p_size, 2) +
            $w['amenities'] * pow($amenityDist, 2)
        );

        $euclideanDist = sqrt($sqDist);

        
        $knnScore = (1 / (1 + ($euclideanDist * 2.2))) * 100;
        $knnScore = max(15, min(99, $knnScore));

        $breakdown = [
            'knn_vector' => [
                'name' => 'KNN Vector Closeness',
                'score' => round($knnScore),
                'note' => 'Euclidean Distance d=' . round($euclideanDist, 3)
            ],
            'price_dist' => [
                'name' => 'Price Closeness',
                'score' => round(max(0, 100 - abs($u_rent - $p_rent) * 100)),
                'note' => 'Rent: ' . CURRENCY_SYMBOL . number_format($prop['rent_price'])
            ],
            'spec_dist' => [
                'name' => 'Layout Dimension',
                'score' => round(max(0, 100 - abs($u_bed - $p_bed) * 100)),
                'note' => "{$prop['bedrooms']} Bed, {$prop['bathrooms']} Bath"
            ]
        ];

        return [
            'score' => $knnScore,
            'breakdown' => $breakdown
        ];
    }

    
    public function calculateCosineSimilarityMatch($pref, $prop) {
        $maxNormRent = 100000;
        $maxNormSize = 3000;
        $maxBedrooms = 5;
        $maxBathrooms = 4;

        
        $u_rent = min(1.0, ((float)($pref['max_budget'] ?? 30000)) / $maxNormRent);
        $u_bed  = min(1.0, ((int)($pref['preferred_bedrooms'] ?? 2)) / $maxBedrooms);
        $u_bath = min(1.0, ((int)($pref['preferred_bathrooms'] ?? 1)) / $maxBathrooms);
        $u_size = min(1.0, ((int)($pref['min_size_sqft'] ?? 500)) / $maxNormSize);

        $prefLoc = trim($pref['preferred_location'] ?? '');
        $u_loc = !empty($prefLoc) ? 1.0 : 0.7;

        $prefType = $pref['preferred_type'] ?? 'Any';
        $u_type = ($prefType !== 'Any') ? 1.0 : 0.8;

        $prefFurn = $pref['furnishing'] ?? 'Any';
        $u_furn = ($prefFurn !== 'Any') ? 1.0 : 0.8;

        $u_wifi     = !empty($pref['req_wifi']) ? 1.0 : 0.2;
        $u_parking  = !empty($pref['req_parking']) ? 1.0 : 0.2;
        $u_water    = !empty($pref['req_water']) ? 1.0 : 0.2;
        $u_kitchen  = !empty($pref['req_kitchen']) ? 1.0 : 0.2;
        $u_ac       = !empty($pref['req_ac']) ? 1.0 : 0.1;
        $u_security = !empty($pref['req_security']) ? 1.0 : 0.1;
        $u_balcony  = !empty($pref['req_balcony']) ? 1.0 : 0.1;

        
        $rentTarget = (float)($pref['max_budget'] ?? 30000);
        $propRent = (float)$prop['rent_price'];
        $rentFitRatio = ($propRent <= $rentTarget) ? 1.0 : max(0.15, 1.0 - (($propRent - $rentTarget) / ($rentTarget * 0.45)));
        $p_rent_comp = $u_rent * $rentFitRatio;

        $p_bed  = min(1.0, ((int)$prop['bedrooms']) / $maxBedrooms);
        $p_bath = min(1.0, ((int)$prop['bathrooms']) / $maxBathrooms);
        $p_size = min(1.0, ((int)$prop['size_sqft']) / $maxNormSize);

        $p_loc = 0.3;
        if (!empty($prefLoc)) {
            if (stripos($prop['city'], $prefLoc) !== false || stripos($prop['address'], $prefLoc) !== false) {
                $p_loc = 1.0;
            } else {
                similar_text(strtolower($prefLoc), strtolower($prop['city']), $percent);
                $p_loc = max(0.2, $percent / 100);
            }
        } else {
            $p_loc = 0.7;
        }

        $p_type = 0.4;
        if ($prefType === 'Any' || strcasecmp($prefType, $prop['property_type']) === 0) {
            $p_type = 1.0;
        } elseif (($prefType === 'Apartment' && $prop['property_type'] === 'Flat') ||
                  ($prefType === 'Flat' && $prop['property_type'] === 'Apartment')) {
            $p_type = 0.85;
        }

        $p_furn = 0.5;
        if ($prefFurn === 'Any' || strcasecmp($prefFurn, $prop['furnishing']) === 0) {
            $p_furn = 1.0;
        } elseif ($prop['furnishing'] === 'Semi-Furnished') {
            $p_furn = 0.75;
        }

        $p_wifi     = !empty($prop['has_wifi']) ? 1.0 : 0.0;
        $p_parking  = !empty($prop['has_parking']) ? 1.0 : 0.0;
        $p_water    = !empty($prop['has_water_supply']) ? 1.0 : 0.0;
        $p_kitchen  = !empty($prop['has_kitchen']) ? 1.0 : 0.0;
        $p_ac       = !empty($prop['has_ac']) ? 1.0 : 0.0;
        $p_security = !empty($prop['has_security']) ? 1.0 : 0.0;
        $p_balcony  = !empty($prop['has_balcony']) ? 1.0 : 0.0;

        
        $w = [
            'budget'   => 2.5,
            'bed'      => 1.5,
            'bath'     => 1.0,
            'size'     => 1.0,
            'loc'      => 2.5,
            'type'     => 1.5,
            'furn'     => 1.0,
            'wifi'     => 1.0,
            'parking'  => 1.0,
            'water'    => 1.2,
            'kitchen'  => 1.0,
            'ac'       => 0.8,
            'security' => 0.8,
            'balcony'  => 0.7
        ];

        $vecU = [
            'budget'   => $u_rent * $w['budget'],
            'bed'      => $u_bed * $w['bed'],
            'bath'     => $u_bath * $w['bath'],
            'size'     => $u_size * $w['size'],
            'loc'      => $u_loc * $w['loc'],
            'type'     => $u_type * $w['type'],
            'furn'     => $u_furn * $w['furn'],
            'wifi'     => $u_wifi * $w['wifi'],
            'parking'  => $u_parking * $w['parking'],
            'water'    => $u_water * $w['water'],
            'kitchen'  => $u_kitchen * $w['kitchen'],
            'ac'       => $u_ac * $w['ac'],
            'security' => $u_security * $w['security'],
            'balcony'  => $u_balcony * $w['balcony'],
        ];

        $vecP = [
            'budget'   => $p_rent_comp * $w['budget'],
            'bed'      => $p_bed * $w['bed'],
            'bath'     => $p_bath * $w['bath'],
            'size'     => $p_size * $w['size'],
            'loc'      => $p_loc * $w['loc'],
            'type'     => $p_type * $w['type'],
            'furn'     => $p_furn * $w['furn'],
            'wifi'     => $p_wifi * $w['wifi'],
            'parking'  => $p_parking * $w['parking'],
            'water'    => $p_water * $w['water'],
            'kitchen'  => $p_kitchen * $w['kitchen'],
            'ac'       => $p_ac * $w['ac'],
            'security' => $p_security * $w['security'],
            'balcony'  => $p_balcony * $w['balcony'],
        ];

        
        $dotProduct = 0.0;
        $normU = 0.0;
        $normP = 0.0;

        foreach ($vecU as $k => $uVal) {
            $pVal = $vecP[$k];
            $dotProduct += ($uVal * $pVal);
            $normU += ($uVal * $uVal);
            $normP += ($pVal * $pVal);
        }

        $normU = sqrt($normU);
        $normP = sqrt($normP);

        $cosineSim = ($normU > 0 && $normP > 0) ? ($dotProduct / ($normU * $normP)) : 0.0;

        
        $cosineScore = max(15, min(99, $cosineSim * 100));

        $breakdown = [
            'cosine_vector' => [
                'name' => 'Cosine Vector Similarity (cos θ)',
                'score' => round($cosineScore),
                'note' => 'cos(θ) = ' . number_format($cosineSim, 4) . ' | Dot Product: ' . round($dotProduct, 2)
            ],
            'budget_fit' => [
                'name' => 'Budget Vector Fit',
                'score' => round($rentFitRatio * 100),
                'note' => 'Rent: ' . CURRENCY_SYMBOL . number_format($prop['rent_price']) . ' vs Max Budget: ' . CURRENCY_SYMBOL . number_format($rentTarget)
            ],
            'location_type' => [
                'name' => 'Location & Type Alignment',
                'score' => round((($p_loc * 0.6) + ($p_type * 0.4)) * 100),
                'note' => "{$prop['city']} • {$prop['property_type']}"
            ]
        ];

        return [
            'score' => $cosineScore,
            'breakdown' => $breakdown
        ];
    }

    
    public function getMatchBadge($score) {
        if ($score >= 90) {
            return [
                'text' => $score . '% Match',
                'class' => 'bg-success text-white',
                'icon' => 'fa-solid fa-fire',
                'label' => 'Top Recommended'
            ];
        } elseif ($score >= 75) {
            return [
                'text' => $score . '% Match',
                'class' => 'bg-primary text-white',
                'icon' => 'fa-solid fa-thumbs-up',
                'label' => 'Strong Match'
            ];
        } elseif ($score >= 60) {
            return [
                'text' => $score . '% Match',
                'class' => 'bg-info text-dark',
                'icon' => 'fa-solid fa-check',
                'label' => 'Good Fit'
            ];
        } else {
            return [
                'text' => $score . '% Match',
                'class' => 'bg-secondary text-white',
                'icon' => 'fa-solid fa-circle-info',
                'label' => 'Partial Match'
            ];
        }
    }
}
