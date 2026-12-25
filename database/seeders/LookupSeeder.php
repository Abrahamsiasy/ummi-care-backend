<?php

namespace Database\Seeders;

use App\Models\AllergyType;
use App\Models\ComplicationType;
use App\Models\ConditionType;
use App\Models\DangerSign;
use App\Models\FacilityType;
use App\Models\IllnessType;
use App\Models\LabTestType;
use App\Models\Lookup;
use App\Models\MedicationCatalog;
use App\Models\MissedVisitReason;
use App\Models\ReferralReason;
use App\Models\RiskFactor;
use App\Models\ServiceType;
use App\Models\StaffCadre;
use App\Models\StaffDocumentType;
use App\Models\Vaccine;
use Illuminate\Database\Seeder;

class LookupSeeder extends Seeder
{
    public function run(): void
    {
        $this->seed(FacilityType::class, false, [
            ['hospital', 'Hospital'],
            ['phcc', 'Primary health care centre (PHCC)'],
            ['phcu', 'Primary health care unit (PHCU)'],
            ['private_clinic', 'Private clinic'],
            ['mobile_outreach', 'Mobile or outreach site'],
            ['other', 'Other'],
        ]);

        $this->seed(ServiceType::class, false, [
            ['antenatal_care', 'Antenatal care'],
            ['delivery', 'Delivery'],
            ['postnatal_care', 'Postnatal care'],
            ['immunisation', 'Immunisation'],
            ['emergency_obstetric_care', 'Emergency obstetric care'],
            ['laboratory', 'Laboratory'],
            ['family_planning', 'Family planning'],
            ['physiotherapy', 'Physiotherapy'],
        ]);

        $this->seed(ConditionType::class, true, [
            ['high_blood_pressure', 'High blood pressure', ['category' => 'chronic', 'applies_to' => 'mother']],
            ['diabetes', 'Diabetes', ['category' => 'chronic', 'applies_to' => 'mother']],
            ['heart_disease', 'Heart disease', ['category' => 'chronic', 'applies_to' => 'mother']],
            ['asthma', 'Asthma', ['category' => 'chronic', 'applies_to' => 'both']],
            ['epilepsy', 'Epilepsy', ['category' => 'chronic', 'applies_to' => 'both']],
            ['sickle_cell_disease', 'Sickle cell disease', ['category' => 'chronic', 'applies_to' => 'both']],
            ['hiv', 'HIV', ['category' => 'infection', 'applies_to' => 'both', 'is_sensitive' => true]],
            ['syphilis', 'Syphilis', ['category' => 'infection', 'applies_to' => 'mother', 'is_sensitive' => true]],
            ['hepatitis_b', 'Hepatitis B', ['category' => 'infection', 'applies_to' => 'both', 'is_sensitive' => true]],
            ['tuberculosis', 'Tuberculosis', ['category' => 'infection', 'applies_to' => 'both']],
            ['malaria_history', 'Malaria (history)', ['category' => 'infection', 'applies_to' => 'mother']],
            ['anaemia', 'Anaemia', ['category' => 'other', 'applies_to' => 'both']],
            ['disability', 'Disability', ['category' => 'disability_injury', 'applies_to' => 'both']],
            ['war_injury', 'War injury', ['category' => 'disability_injury', 'applies_to' => 'mother']],
            ['mental_health_concern', 'Mental health concern', ['category' => 'mental_health', 'applies_to' => 'mother', 'is_sensitive' => true]],
            ['congenital_condition', 'Congenital condition', ['category' => 'congenital', 'applies_to' => 'baby']],
            ['other', 'Other', ['category' => 'other', 'applies_to' => 'both']],
        ]);

        $this->seed(ComplicationType::class, true, [
            ['pre_eclampsia', 'Pre-eclampsia or high blood pressure', ['applies_to' => 'pregnancy', 'default_severity' => 'severe']],
            ['bleeding_in_pregnancy', 'Bleeding in pregnancy', ['applies_to' => 'pregnancy', 'default_severity' => 'severe']],
            ['severe_anaemia', 'Severe anaemia', ['applies_to' => 'pregnancy', 'default_severity' => 'severe']],
            ['infection_or_fever', 'Infection or fever', ['applies_to' => 'pregnancy', 'default_severity' => 'moderate']],
            ['gestational_diabetes', 'Gestational diabetes', ['applies_to' => 'pregnancy', 'default_severity' => 'moderate']],
            ['reduced_baby_movement', 'Reduced baby movement', ['applies_to' => 'pregnancy', 'default_severity' => 'severe']],
            ['early_labour', 'Early labour', ['applies_to' => 'pregnancy', 'default_severity' => 'severe']],
            ['breech_position', 'Breech position', ['applies_to' => 'delivery', 'default_severity' => 'moderate']],
            ['prolonged_labour', 'Prolonged labour', ['applies_to' => 'delivery', 'default_severity' => 'severe']],
            ['heavy_bleeding_after_birth', 'Heavy bleeding after birth', ['applies_to' => 'postnatal_mother', 'default_severity' => 'severe']],
            ['retained_placenta', 'Retained placenta', ['applies_to' => 'delivery', 'default_severity' => 'severe']],
            ['low_birth_weight', 'Low birth weight', ['applies_to' => 'baby', 'default_severity' => 'moderate']],
            ['birth_asphyxia', 'Birth asphyxia', ['applies_to' => 'baby', 'default_severity' => 'severe']],
            ['newborn_infection', 'Newborn infection', ['applies_to' => 'baby', 'default_severity' => 'severe']],
            ['newborn_jaundice', 'Newborn jaundice', ['applies_to' => 'baby', 'default_severity' => 'moderate']],
            ['other', 'Other', ['applies_to' => 'pregnancy', 'default_severity' => 'moderate']],
        ]);

        $this->seed(MedicationCatalog::class, true, [
            ['iron_folic_acid', 'Iron and folic acid', ['form' => 'tablet', 'category' => 'supplement']],
            ['malaria_prevention', 'Malaria prevention', ['form' => 'tablet', 'category' => 'antimalarial']],
            ['hiv_treatment', 'HIV treatment', ['form' => 'tablet', 'category' => 'antiretroviral', 'is_sensitive' => true]],
            ['antibiotic_unspecified', 'Antibiotic (unspecified)', ['form' => 'tablet', 'category' => 'antibiotic']],
            ['blood_pressure_medicine', 'Blood pressure medicine', ['form' => 'tablet', 'category' => 'antihypertensive']],
            ['paracetamol', 'Paracetamol', ['form' => 'tablet', 'category' => 'analgesic']],
            ['traditional_herbal', 'Traditional or herbal remedy', ['form' => 'other', 'category' => 'traditional_herbal']],
            ['other', 'Other', ['form' => 'other', 'category' => 'other']],
        ]);

        $this->seed(AllergyType::class, true, [
            ['penicillin', 'Penicillin', ['category' => 'medicine']],
            ['sulfa_medicines', 'Sulfa medicines', ['category' => 'medicine']],
            ['peanuts', 'Peanuts', ['category' => 'food']],
            ['other', 'Other', ['category' => 'other']],
        ]);

        $this->seed(Vaccine::class, true, [
            ['bcg', 'BCG', ['applies_to' => 'baby', 'total_doses' => 1, 'first_dose_number' => 1, 'route' => 'intradermal', 'catch_up_max_age_months' => 59]],
            ['opv', 'OPV', ['applies_to' => 'baby', 'total_doses' => 4, 'first_dose_number' => 0, 'route' => 'oral', 'catch_up_max_age_months' => 59]],
            ['penta', 'Penta DTP-HepB-Hib', ['applies_to' => 'baby', 'total_doses' => 3, 'first_dose_number' => 1, 'route' => 'intramuscular', 'catch_up_max_age_months' => 59]],
            ['ipv', 'IPV', ['applies_to' => 'baby', 'total_doses' => 2, 'first_dose_number' => 1, 'route' => 'intramuscular', 'catch_up_max_age_months' => 59]],
            ['mcv', 'Measles MCV', ['applies_to' => 'baby', 'total_doses' => 2, 'first_dose_number' => 1, 'route' => 'subcutaneous', 'catch_up_max_age_months' => 59]],
            ['pcv', 'PCV', ['applies_to' => 'baby', 'total_doses' => 3, 'first_dose_number' => 1, 'route' => 'intramuscular', 'catch_up_max_age_months' => 59, 'is_active' => false]],
            ['rotavirus', 'Rotavirus', ['applies_to' => 'baby', 'total_doses' => 2, 'first_dose_number' => 1, 'route' => 'oral', 'catch_up_max_age_months' => 59, 'is_active' => false]],
            ['td', 'Td tetanus-diphtheria', ['applies_to' => 'mother', 'total_doses' => 5, 'first_dose_number' => 1, 'route' => 'intramuscular', 'catch_up_max_age_months' => null]],
        ]);

        $this->seed(DangerSign::class, true, [
            ['vaginal_bleeding', 'Vaginal bleeding', ['applies_to' => 'pregnancy', 'suggests_referral' => true, 'urgency' => 'emergency']],
            ['convulsions', 'Convulsions', ['applies_to' => 'pregnancy', 'suggests_referral' => true, 'urgency' => 'emergency']],
            ['severe_headache_blurred_vision', 'Severe headache with blurred vision', ['applies_to' => 'pregnancy', 'suggests_referral' => true, 'urgency' => 'urgent']],
            ['fever', 'Fever', ['applies_to' => 'pregnancy', 'suggests_referral' => true, 'urgency' => 'urgent']],
            ['severe_abdominal_pain', 'Severe abdominal pain', ['applies_to' => 'pregnancy', 'suggests_referral' => true, 'urgency' => 'emergency']],
            ['fast_or_difficult_breathing', 'Fast or difficult breathing', ['applies_to' => 'pregnancy', 'suggests_referral' => true, 'urgency' => 'emergency']],
            ['baby_moving_less', 'Baby moving less', ['applies_to' => 'pregnancy', 'suggests_referral' => true, 'urgency' => 'urgent']],
            ['water_breaking_early', 'Water breaking early', ['applies_to' => 'pregnancy', 'suggests_referral' => true, 'urgency' => 'urgent']],
            ['newborn_not_feeding', 'Not feeding', ['applies_to' => 'newborn', 'suggests_referral' => true, 'urgency' => 'emergency']],
            ['newborn_convulsions', 'Convulsions', ['applies_to' => 'newborn', 'suggests_referral' => true, 'urgency' => 'emergency']],
            ['newborn_fast_breathing', 'Fast breathing', ['applies_to' => 'newborn', 'suggests_referral' => true, 'urgency' => 'emergency']],
            ['chest_indrawing', 'Chest indrawing', ['applies_to' => 'newborn', 'suggests_referral' => true, 'urgency' => 'emergency']],
            ['newborn_fever', 'Fever', ['applies_to' => 'newborn', 'suggests_referral' => true, 'urgency' => 'urgent']],
            ['too_cold', 'Too cold', ['applies_to' => 'newborn', 'suggests_referral' => true, 'urgency' => 'urgent']],
            ['yellow_skin_or_eyes', 'Yellow skin or eyes', ['applies_to' => 'newborn', 'suggests_referral' => true, 'urgency' => 'urgent']],
            ['cord_red_or_pus', 'Red or pus at umbilical cord', ['applies_to' => 'newborn', 'suggests_referral' => true, 'urgency' => 'urgent']],
        ]);

        $this->seed(LabTestType::class, true, [
            ['haemoglobin', 'Haemoglobin', ['result_type' => 'numeric', 'unit' => 'g/dL', 'applies_to' => 'mother']],
            ['urine_protein', 'Urine protein', ['result_type' => 'select', 'options' => ['negative', 'trace', '+', '++', '+++'], 'applies_to' => 'mother']],
            ['urine_glucose', 'Urine glucose', ['result_type' => 'select', 'options' => ['negative', 'trace', '+', '++', '+++'], 'applies_to' => 'mother']],
            ['hiv_test', 'HIV test', ['result_type' => 'positive_negative', 'is_sensitive' => true, 'applies_to' => 'mother']],
            ['syphilis_test', 'Syphilis test', ['result_type' => 'positive_negative', 'is_sensitive' => true, 'applies_to' => 'mother']],
            ['hepatitis_b_test', 'Hepatitis B test', ['result_type' => 'positive_negative', 'is_sensitive' => true, 'applies_to' => 'mother']],
            ['malaria_rapid_test', 'Malaria rapid test', ['result_type' => 'positive_negative', 'applies_to' => 'both']],
            ['blood_group', 'Blood group', ['result_type' => 'select', 'options' => ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'], 'applies_to' => 'mother']],
        ]);

        $this->seed(RiskFactor::class, true, [
            ['previous_caesarean', 'Previous caesarean', ['rule_key' => 'previous_csections_at_least', 'rule_params' => ['count' => 1]]],
            ['previous_stillbirth_or_newborn_death', 'Previous stillbirth or newborn death', ['rule_key' => 'previous_stillbirths_or_neonatal_deaths_at_least', 'rule_params' => ['count' => 1]]],
            ['many_previous_births', 'Many previous births', ['rule_key' => 'parity_at_least', 'rule_params' => null]],
            ['very_young_mother', 'Very young mother', ['rule_key' => 'age_below', 'rule_params' => null]],
            ['older_mother', 'Older mother', ['rule_key' => 'age_above', 'rule_params' => null]],
            ['high_blood_pressure', 'High blood pressure', ['rule_key' => 'has_condition', 'rule_params' => ['condition_codes' => ['high_blood_pressure']]]],
            ['diabetes', 'Diabetes', ['rule_key' => 'has_condition', 'rule_params' => ['condition_codes' => ['diabetes']]]],
            ['hiv_positive', 'HIV positive', ['rule_key' => 'has_condition', 'rule_params' => ['condition_codes' => ['hiv']]]],
            ['twins_or_more', 'Twins or more', ['rule_key' => 'multiple_pregnancy', 'rule_params' => []]],
            ['previous_heavy_bleeding_after_birth', 'Previous heavy bleeding after birth', ['rule_key' => null, 'rule_params' => null]],
            ['short_gap_since_last_birth', 'Short gap since last birth', ['rule_key' => 'birth_interval_months_below', 'rule_params' => ['months' => 24]]],
        ]);

        $this->seed(IllnessType::class, true, [
            ['fever', 'Fever', ['applies_to' => 'baby', 'suggests_referral' => true]],
            ['diarrhoea', 'Diarrhoea', ['applies_to' => 'baby', 'suggests_referral' => true]],
            ['pneumonia', 'Pneumonia or cough with fast breathing', ['applies_to' => 'baby', 'suggests_referral' => true]],
            ['jaundice', 'Jaundice', ['applies_to' => 'baby', 'suggests_referral' => true]],
            ['malaria', 'Malaria', ['applies_to' => 'child', 'suggests_referral' => true]],
            ['skin_infection', 'Skin infection', ['applies_to' => 'baby', 'suggests_referral' => false]],
            ['eye_infection', 'Eye infection', ['applies_to' => 'baby', 'suggests_referral' => false]],
            ['other', 'Other', ['applies_to' => 'baby', 'suggests_referral' => false]],
        ]);

        $this->seed(ReferralReason::class, false, [
            ['danger_sign', 'Danger sign', ['applies_to' => 'both']],
            ['complication', 'Complication', ['applies_to' => 'mother']],
            ['delivery_planning', 'Delivery planning', ['applies_to' => 'mother']],
            ['test_needed', 'Test needed', ['applies_to' => 'both']],
            ['other', 'Other', ['applies_to' => 'both']],
        ]);

        $this->seed(MissedVisitReason::class, false, [
            ['forgot', 'Forgot'],
            ['no_transport', 'No transport'],
            ['cost', 'Cost'],
            ['sick', 'Sick'],
            ['travelled', 'Travelled'],
            ['family_did_not_allow', 'Family did not allow'],
            ['insecurity', 'Insecurity'],
            ['moved_away', 'Moved away'],
            ['other', 'Other'],
        ]);

        $this->seed(StaffCadre::class, false, [
            ['midwife', 'Midwife'],
            ['nurse', 'Nurse'],
            ['clinical_officer', 'Clinical officer'],
            ['community_health_worker', 'Community health worker'],
            ['physiotherapist', 'Physiotherapist'],
            ['data_clerk', 'Data clerk'],
            ['other', 'Other'],
        ]);

        $this->seed(StaffDocumentType::class, false, [
            ['national_id', 'National ID or passport', ['requires_number' => true, 'is_sensitive_number' => true]],
            ['professional_licence', 'Professional licence or registration', ['requires_number' => true, 'requires_expiry_date' => true, 'required_for_cadres' => ['midwife', 'nurse']]],
            ['diploma', 'Diploma or certificate'],
            ['employment_contract', 'Employment contract'],
            ['cv', 'CV'],
        ]);
    }

    /**
     * @param  class-string<Lookup>  $model
     * @param  list<array<int|string, mixed>>  $rows
     */
    private function seed(string $model, bool $clinical, array $rows): void
    {
        foreach ($rows as $index => $row) {
            $extra = $row[2] ?? [];
            $model::query()->updateOrCreate(
                ['code' => $row[0]],
                array_merge([
                    'name' => $row[1],
                    'is_active' => $extra['is_active'] ?? true,
                    'is_draft' => $clinical,
                    'sort_order' => $index,
                ], $extra),
            );
        }
    }
}
