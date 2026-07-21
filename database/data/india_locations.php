<?php

declare(strict_types=1);

/**
 * India, its states/union territories, and their districts.
 *
 * Used by the LocationSeeder to populate the countries/states/districts
 * reference tables that back the consignee address dropdowns.
 *
 * NOTE: the district lists cover the established districts of each state.
 * Newly-notified districts change frequently; before production this should
 * be reconciled against an authoritative source (the Local Government
 * Directory, lgdirectory.gov.in). Adding a district here is pure data work —
 * the seeder is idempotent and re-runnable.
 *
 * @return array{name: string, iso2: string, states: array<string, list<string>>}
 */
return [
    'name' => 'India',
    'iso2' => 'IN',
    'states' => [
        'Andhra Pradesh' => [
            'Anantapur', 'Chittoor', 'East Godavari', 'Guntur', 'Kadapa', 'Krishna',
            'Kurnool', 'Nellore', 'Prakasam', 'Srikakulam', 'Visakhapatnam',
            'Vizianagaram', 'West Godavari',
        ],
        'Arunachal Pradesh' => [
            'Anjaw', 'Changlang', 'East Kameng', 'East Siang', 'Lohit', 'Lower Subansiri',
            'Papum Pare', 'Tawang', 'Tirap', 'Upper Siang', 'Upper Subansiri', 'West Kameng',
            'West Siang',
        ],
        'Assam' => [
            'Barpeta', 'Cachar', 'Darrang', 'Dhemaji', 'Dhubri', 'Dibrugarh', 'Goalpara',
            'Golaghat', 'Hailakandi', 'Jorhat', 'Kamrup', 'Karbi Anglong', 'Karimganj',
            'Kokrajhar', 'Lakhimpur', 'Morigaon', 'Nagaon', 'Nalbari', 'Sivasagar',
            'Sonitpur', 'Tinsukia',
        ],
        'Bihar' => [
            'Araria', 'Aurangabad', 'Banka', 'Begusarai', 'Bhagalpur', 'Bhojpur', 'Buxar',
            'Darbhanga', 'Gaya', 'Gopalganj', 'Jamui', 'Jehanabad', 'Katihar', 'Khagaria',
            'Kishanganj', 'Madhepura', 'Madhubani', 'Munger', 'Muzaffarpur', 'Nalanda',
            'Nawada', 'Patna', 'Purnia', 'Rohtas', 'Saharsa', 'Samastipur', 'Saran',
            'Sitamarhi', 'Siwan', 'Vaishali',
        ],
        'Chhattisgarh' => [
            'Balod', 'Baloda Bazar', 'Bastar', 'Bilaspur', 'Dhamtari', 'Durg', 'Janjgir-Champa',
            'Jashpur', 'Kabirdham', 'Korba', 'Koriya', 'Mahasamund', 'Raigarh', 'Raipur',
            'Rajnandgaon', 'Surguja',
        ],
        'Goa' => ['North Goa', 'South Goa'],
        'Gujarat' => [
            'Ahmedabad', 'Amreli', 'Anand', 'Banaskantha', 'Bharuch', 'Bhavnagar', 'Dahod',
            'Gandhinagar', 'Jamnagar', 'Junagadh', 'Kutch', 'Kheda', 'Mehsana', 'Navsari',
            'Panchmahal', 'Patan', 'Porbandar', 'Rajkot', 'Sabarkantha', 'Surat', 'Surendranagar',
            'Vadodara', 'Valsad',
        ],
        'Haryana' => [
            'Ambala', 'Bhiwani', 'Faridabad', 'Fatehabad', 'Gurugram', 'Hisar', 'Jhajjar',
            'Jind', 'Kaithal', 'Karnal', 'Kurukshetra', 'Mahendragarh', 'Panchkula', 'Panipat',
            'Rewari', 'Rohtak', 'Sirsa', 'Sonipat', 'Yamunanagar',
        ],
        'Himachal Pradesh' => [
            'Bilaspur', 'Chamba', 'Hamirpur', 'Kangra', 'Kinnaur', 'Kullu', 'Lahaul and Spiti',
            'Mandi', 'Shimla', 'Sirmaur', 'Solan', 'Una',
        ],
        'Jharkhand' => [
            'Bokaro', 'Chatra', 'Deoghar', 'Dhanbad', 'Dumka', 'East Singhbhum', 'Garhwa',
            'Giridih', 'Godda', 'Gumla', 'Hazaribagh', 'Jamtara', 'Koderma', 'Latehar',
            'Lohardaga', 'Pakur', 'Palamu', 'Ramgarh', 'Ranchi', 'Sahibganj', 'Seraikela Kharsawan',
            'Simdega', 'West Singhbhum',
        ],
        'Karnataka' => [
            'Bagalkot', 'Ballari', 'Belagavi', 'Bengaluru Rural', 'Bengaluru Urban', 'Bidar',
            'Chamarajanagar', 'Chikkaballapura', 'Chikkamagaluru', 'Chitradurga', 'Dakshina Kannada',
            'Davanagere', 'Dharwad', 'Gadag', 'Hassan', 'Haveri', 'Kalaburagi', 'Kodagu', 'Kolar',
            'Koppal', 'Mandya', 'Mysuru', 'Raichur', 'Ramanagara', 'Shivamogga', 'Tumakuru',
            'Udupi', 'Uttara Kannada', 'Vijayapura', 'Yadgir',
        ],
        'Kerala' => [
            'Thiruvananthapuram', 'Kollam', 'Pathanamthitta', 'Alappuzha', 'Kottayam', 'Idukki',
            'Ernakulam', 'Thrissur', 'Palakkad', 'Malappuram', 'Kozhikode', 'Wayanad', 'Kannur',
            'Kasaragod',
        ],
        'Madhya Pradesh' => [
            'Balaghat', 'Betul', 'Bhind', 'Bhopal', 'Chhindwara', 'Damoh', 'Dewas', 'Dhar',
            'Guna', 'Gwalior', 'Hoshangabad', 'Indore', 'Jabalpur', 'Katni', 'Khandwa', 'Khargone',
            'Mandsaur', 'Morena', 'Neemuch', 'Rewa', 'Sagar', 'Satna', 'Sehore', 'Shivpuri',
            'Ujjain', 'Vidisha',
        ],
        'Maharashtra' => [
            'Ahmednagar', 'Akola', 'Amravati', 'Aurangabad', 'Beed', 'Bhandara', 'Buldhana',
            'Chandrapur', 'Dhule', 'Gadchiroli', 'Gondia', 'Hingoli', 'Jalgaon', 'Jalna',
            'Kolhapur', 'Latur', 'Mumbai City', 'Mumbai Suburban', 'Nagpur', 'Nanded', 'Nandurbar',
            'Nashik', 'Osmanabad', 'Palghar', 'Parbhani', 'Pune', 'Raigad', 'Ratnagiri', 'Sangli',
            'Satara', 'Sindhudurg', 'Solapur', 'Thane', 'Wardha', 'Washim', 'Yavatmal',
        ],
        'Manipur' => [
            'Bishnupur', 'Chandel', 'Churachandpur', 'Imphal East', 'Imphal West', 'Senapati',
            'Tamenglong', 'Thoubal', 'Ukhrul',
        ],
        'Meghalaya' => [
            'East Garo Hills', 'East Khasi Hills', 'Jaintia Hills', 'Ri Bhoi', 'South Garo Hills',
            'West Garo Hills', 'West Khasi Hills',
        ],
        'Mizoram' => [
            'Aizawl', 'Champhai', 'Kolasib', 'Lawngtlai', 'Lunglei', 'Mamit', 'Saiha', 'Serchhip',
        ],
        'Nagaland' => [
            'Dimapur', 'Kiphire', 'Kohima', 'Longleng', 'Mokokchung', 'Mon', 'Peren', 'Phek',
            'Tuensang', 'Wokha', 'Zunheboto',
        ],
        'Odisha' => [
            'Angul', 'Balangir', 'Balasore', 'Bargarh', 'Bhadrak', 'Cuttack', 'Dhenkanal',
            'Ganjam', 'Jagatsinghpur', 'Jajpur', 'Jharsuguda', 'Kalahandi', 'Kendrapara',
            'Kendujhar', 'Khordha', 'Koraput', 'Mayurbhanj', 'Nabarangpur', 'Nayagarh', 'Puri',
            'Rayagada', 'Sambalpur', 'Sundargarh',
        ],
        'Punjab' => [
            'Amritsar', 'Barnala', 'Bathinda', 'Faridkot', 'Fatehgarh Sahib', 'Fazilka',
            'Ferozepur', 'Gurdaspur', 'Hoshiarpur', 'Jalandhar', 'Kapurthala', 'Ludhiana', 'Mansa',
            'Moga', 'Mohali', 'Muktsar', 'Pathankot', 'Patiala', 'Rupnagar', 'Sangrur',
            'Shaheed Bhagat Singh Nagar', 'Tarn Taran',
        ],
        'Rajasthan' => [
            'Ajmer', 'Alwar', 'Banswara', 'Baran', 'Barmer', 'Bharatpur', 'Bhilwara', 'Bikaner',
            'Bundi', 'Chittorgarh', 'Churu', 'Dausa', 'Dholpur', 'Dungarpur', 'Hanumangarh',
            'Jaipur', 'Jaisalmer', 'Jalore', 'Jhalawar', 'Jhunjhunu', 'Jodhpur', 'Karauli', 'Kota',
            'Nagaur', 'Pali', 'Pratapgarh', 'Rajsamand', 'Sawai Madhopur', 'Sikar', 'Sirohi',
            'Sri Ganganagar', 'Tonk', 'Udaipur',
        ],
        'Sikkim' => ['East Sikkim', 'North Sikkim', 'South Sikkim', 'West Sikkim'],
        'Tamil Nadu' => [
            'Ariyalur', 'Chengalpattu', 'Chennai', 'Coimbatore', 'Cuddalore', 'Dharmapuri',
            'Dindigul', 'Erode', 'Kanchipuram', 'Kanyakumari', 'Karur', 'Krishnagiri', 'Madurai',
            'Nagapattinam', 'Namakkal', 'Nilgiris', 'Perambalur', 'Pudukkottai', 'Ramanathapuram',
            'Salem', 'Sivaganga', 'Thanjavur', 'Theni', 'Thoothukudi', 'Tiruchirappalli',
            'Tirunelveli', 'Tiruppur', 'Tiruvallur', 'Tiruvannamalai', 'Vellore', 'Viluppuram',
            'Virudhunagar',
        ],
        'Telangana' => [
            'Adilabad', 'Hyderabad', 'Jagtial', 'Jangaon', 'Karimnagar', 'Khammam', 'Mahbubnagar',
            'Medak', 'Nalgonda', 'Nizamabad', 'Rangareddy', 'Sangareddy', 'Siddipet', 'Suryapet',
            'Warangal',
        ],
        'Tripura' => [
            'Dhalai', 'Gomati', 'Khowai', 'North Tripura', 'Sepahijala', 'South Tripura',
            'Unakoti', 'West Tripura',
        ],
        'Uttar Pradesh' => [
            'Agra', 'Aligarh', 'Prayagraj', 'Ambedkar Nagar', 'Amethi', 'Amroha', 'Auraiya',
            'Ayodhya', 'Azamgarh', 'Baghpat', 'Bahraich', 'Ballia', 'Balrampur', 'Banda',
            'Barabanki', 'Bareilly', 'Basti', 'Bijnor', 'Budaun', 'Bulandshahr', 'Chandauli',
            'Deoria', 'Etah', 'Etawah', 'Farrukhabad', 'Fatehpur', 'Firozabad', 'Gautam Buddha Nagar',
            'Ghaziabad', 'Ghazipur', 'Gonda', 'Gorakhpur', 'Hardoi', 'Hathras', 'Jalaun', 'Jaunpur',
            'Jhansi', 'Kanpur Nagar', 'Kaushambi', 'Lakhimpur Kheri', 'Lalitpur', 'Lucknow',
            'Maharajganj', 'Mainpuri', 'Mathura', 'Mau', 'Meerut', 'Mirzapur', 'Moradabad',
            'Muzaffarnagar', 'Pilibhit', 'Pratapgarh', 'Raebareli', 'Rampur', 'Saharanpur',
            'Sambhal', 'Shahjahanpur', 'Shamli', 'Shravasti', 'Siddharthnagar', 'Sitapur',
            'Sonbhadra', 'Sultanpur', 'Unnao', 'Varanasi',
        ],
        'Uttarakhand' => [
            'Almora', 'Bageshwar', 'Chamoli', 'Champawat', 'Dehradun', 'Haridwar', 'Nainital',
            'Pauri Garhwal', 'Pithoragarh', 'Rudraprayag', 'Tehri Garhwal', 'Udham Singh Nagar',
            'Uttarkashi',
        ],
        'West Bengal' => [
            'Alipurduar', 'Bankura', 'Birbhum', 'Cooch Behar', 'Dakshin Dinajpur', 'Darjeeling',
            'Hooghly', 'Howrah', 'Jalpaiguri', 'Jhargram', 'Kalimpong', 'Kolkata', 'Malda',
            'Murshidabad', 'Nadia', 'North 24 Parganas', 'Paschim Bardhaman', 'Paschim Medinipur',
            'Purba Bardhaman', 'Purba Medinipur', 'Purulia', 'South 24 Parganas', 'Uttar Dinajpur',
        ],
        'Andaman and Nicobar Islands' => ['Nicobar', 'North and Middle Andaman', 'South Andaman'],
        'Chandigarh' => ['Chandigarh'],
        'Dadra and Nagar Haveli and Daman and Diu' => ['Dadra and Nagar Haveli', 'Daman', 'Diu'],
        'Delhi' => [
            'Central Delhi', 'East Delhi', 'New Delhi', 'North Delhi', 'North East Delhi',
            'North West Delhi', 'Shahdara', 'South Delhi', 'South East Delhi', 'South West Delhi',
            'West Delhi',
        ],
        'Jammu and Kashmir' => [
            'Anantnag', 'Bandipora', 'Baramulla', 'Budgam', 'Doda', 'Ganderbal', 'Jammu', 'Kathua',
            'Kishtwar', 'Kulgam', 'Kupwara', 'Poonch', 'Pulwama', 'Rajouri', 'Ramban', 'Reasi',
            'Samba', 'Shopian', 'Srinagar', 'Udhampur',
        ],
        'Ladakh' => ['Kargil', 'Leh'],
        'Lakshadweep' => ['Lakshadweep'],
        'Puducherry' => ['Karaikal', 'Mahe', 'Puducherry', 'Yanam'],
    ],
];
