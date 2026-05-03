<?php
// Expect $selected_city from parent file
if (!isset($selected_city)) {
    $selected_city = "";
}

$cities = [
    "Punjab" => ["Lahore","Kasur","Sheikhupura","Nankana Sahib","Faisalabad","Jhang",
        "Toba Tek Singh","Chiniot","Gujranwala","Sialkot","Gujrat","Hafizabad",
        "Mandi Bahauddin","Rawalpindi","Attock","Chakwal","Jhelum","Sargodha","Khushab",
        "Mianwali","Bahawalpur","Bahawalnagar","Rahim Yar Khan","Lodhran","Multan",
        "Khanewal","Vehari","Dera Ghazi Khan","Muzaffargarh","Rajanpur","Layyah"
    ],

    "Sindh" => ["Karachi","Hyderabad","Thatta","Sujawal","Sukkur","Ghotki","Khairpur",
        "Shikarpur","Larkana","Jacobabad","Qambar-Shahdadkot","Mirpur Khas","Umerkot",
        "Tharparkar","Nawabshah","Sanghar"
    ],

    "Khyber Pakhtunkhwa" => ["Peshawar","Charsadda","Mardan","Swat","Mingora","Dir","Buner",
        "Chitral","Abbottabad","Haripur","Mansehra","Battagram","Dera Ismail Khan",
        "Tank","Lakki Marwat","Bannu","Kohat"
    ],

    "Balochistan" => ["Quetta","Pishin","Killa Abdullah","Zhob","Sibi","Dera Bugti",
        "Jafarabad","Gwadar","Turbat","Panjgur","Kech","Kalat","Khuzdar","Mastung"
    ],

    "Islamabad Capital Territory" => ["Islamabad"],
    "Gilgit-Baltistan" => ["Gilgit","Skardu","Hunza","Ghizer","Diamer","Astore"],
    "Azad Jammu & Kashmir" => ["Muzaffarabad","Mirpur","Bhimber","Kotli","Rawalakot","Poonch","Neelum Valley"]
];

foreach ($cities as $province => $provinceCities) {
    echo "<optgroup label=\"$province\">";
    foreach ($provinceCities as $city) {
        $sel = ($city === $selected_city) ? "selected" : "";
        echo "<option value=\"$city\" $sel>$city</option>";
    }
    echo "</optgroup>";
}
