<?php

return [
    'announcements' => [
        ['label' => 'Typhoon / Severe Weather', 'title' => 'Typhoon and Severe Weather Advisory', 'content' => 'Prepare essential supplies, secure loose outdoor items, and monitor official weather updates. Avoid unnecessary travel in hazardous conditions. Follow instructions from local authorities.', 'category' => 'calamity'],
        ['label' => 'Flooding', 'title' => 'Flood Safety Advisory', 'content' => 'Avoid floodwater and flooded roads. Move to higher ground if water is rising and follow verified evacuation instructions. Keep emergency contacts available.', 'category' => 'calamity'],
        ['label' => 'Earthquake', 'title' => 'Earthquake Safety Advisory', 'content' => 'During shaking, drop, cover and hold on. After shaking stops, move carefully to a safe open area if necessary, avoid damaged structures, and monitor official instructions.', 'category' => 'calamity'],
        ['label' => 'Fire', 'title' => 'Fire Safety Alert', 'content' => 'Avoid the affected area, leave unsafe buildings by a safe exit, and contact emergency responders. Do not re-enter a damaged building until authorities confirm it is safe.', 'category' => 'emergency'],
        ['label' => 'Evacuation', 'title' => 'Evacuation Safety Advisory', 'content' => 'Prepare essential documents, medicines and supplies. Follow verified instructions from local authorities regarding evacuation routes and designated evacuation centers. Assist vulnerable household members where safe.', 'category' => 'emergency'],
        ['label' => 'Landslide', 'title' => 'Landslide Safety Advisory', 'content' => 'Stay away from unstable slopes, falling debris and affected roads. If signs of ground movement are observed, move to a safer location and inform emergency responders.', 'category' => 'calamity'],
        ['label' => 'Medical emergency', 'title' => 'Medical Emergency Advisory', 'content' => 'Keep emergency hotlines accessible. Seek immediate professional assistance for serious illness or injury. Give responders clear location information and keep access routes clear.', 'category' => 'emergency'],
        ['label' => 'Public safety', 'title' => 'Public Safety Alert', 'content' => 'Stay alert, avoid unsafe areas, and follow verified directions from local authorities. Report urgent threats through the official emergency channels.', 'category' => 'emergency'],
        ['label' => 'Power interruption', 'title' => 'Power Interruption Advisory', 'content' => 'Use flashlights safely, keep essential devices charged where possible, and avoid damaged electrical equipment or fallen power lines. Follow verified service updates.', 'category' => 'advisory'],
        ['label' => 'All-clear / recovery', 'title' => 'Recovery and Safety Advisory', 'content' => 'Return to affected areas only when authorized. Watch for remaining hazards, avoid damaged infrastructure and continue monitoring official updates.', 'category' => 'advisory'],
    ],
    'escalations' => [
        'Additional response resources' => 'The incident requires resources or personnel beyond the available local response capacity. Coordinate appropriate assistance.',
        'Medical or rescue assistance' => 'Specialized medical or rescue assessment and assistance are requested at the reported location.',
        'Fire or hazardous conditions' => 'Specialized fire or hazard assessment and response assistance are requested.',
        'Disaster coordination' => 'Additional disaster-response coordination, assessment, or evacuation support is requested.',
        'Law enforcement assistance' => 'Appropriate law enforcement assessment and assistance are requested for the reported situation.',
        'Social welfare assistance' => 'Assessment and appropriate social welfare assistance are requested for affected persons.',
        'Infrastructure or utility hazard' => 'Specialized technical assessment and assistance are requested for a reported infrastructure or utility hazard.',
        'Inter-agency coordination' => 'Coordinated assessment and response across relevant agencies are requested.',
    ],
    'incidents' => [
        'Road accident' => 'A road traffic accident has been reported at the marked location. Assistance and assessment are requested.',
        'Fire / smoke' => 'Fire or smoke has been observed at the marked location. Please assess the situation and provide appropriate assistance.',
        'Flooding' => 'Flooding has been observed at the marked location. Assessment of affected access routes and nearby households is requested.',
        'Severe weather damage' => 'Possible severe weather damage has been observed at the marked location. Assessment and assistance are requested.',
        'Earthquake damage' => 'Possible earthquake-related damage has been reported at the marked location. Safety assessment is requested.',
        'Landslide / obstruction' => 'A possible landslide or road obstruction has been observed at the marked location. Please assess the hazard and access conditions.',
        'Medical assistance' => 'A person at the marked location may require medical assistance. Please assess the situation and coordinate appropriate response.',
        'Public disturbance' => 'A public disturbance has been reported at the marked location. Please assess the situation and take appropriate action.',
        'Suspicious activity' => 'Suspicious activity has been observed at the marked location. Please assess the report and determine whether assistance is needed.',
        'Infrastructure hazard' => 'A possible infrastructure or utility hazard has been observed at the marked location. Safety assessment is requested.',
        'Community safety concern' => 'A community safety concern has been reported at the marked location. Please assess and coordinate appropriate assistance.',
    ],
];
