INSERT INTO endpoints (group_id, method, path, summary, summary_hy, description, description_hy, status, version, params, response_example, response_status, sort_order, created_by)
SELECT (SELECT id FROM groups WHERE name = 'Patient Scheduling' ORDER BY id LIMIT 1), v.method, v.path, v.summary, v.summary_hy, v.description, v.description_hy, 'published', 'v1', v.params, v.response_example, 200,
       (SELECT COALESCE(MAX(sort_order), 0) FROM endpoints) + v.n, (SELECT id FROM users WHERE username = 'admin')
FROM (VALUES
('GET', '/legacy-api/get_hospital_doctor_work_time', 'Get Doctor Work Schedule', 'Բժշկի աշխատանքային գրաֆիկ', 'Returns doctors'' weekly work schedules: working days, work hours, break, admission duration, and the telemedicine / state / VIP time windows. Omit doctor_ssn to get all schedules. Requires header: Authorization: Bearer <static API token>. Example request: GET /legacy-api/get_hospital_doctor_work_time?doctor_ssn=0001', 'Վերադարձնում է բժիշկների շաբաթական աշխատանքային գրաֆիկը՝ աշխատանքային օրեր, ժամեր, ընդմիջում, ընդունելության տևողություն, ինչպես նաև հեռուստաբժշկական / պետական / VIP ժամանակահատվածները։ Առանց doctor_ssn-ի վերադարձնում է բոլոր գրաֆիկները։ Պահանջվում է վերնագիր՝ Authorization: Bearer <static API token>։ Հարցման օրինակ՝ GET /legacy-api/get_hospital_doctor_work_time?doctor_ssn=0001', '{"doctor_ssn": "string (optional) - Optional — filters to a single doctor"}', '[
  {
    "id": 1,
    "doctor_id": "1",
    "doctor_ssn": "0001",
    "days_of_the_week": "1,2,3,4,5",
    "work_start": "09:00:00",
    "work_end": "18:00:00",
    "break_start": "13:00:00",
    "break_duration": 60,
    "duration_of_admission": 30,
    "telemed_start": "16:00:00",
    "telemed_end": "18:00:00",
    "state_start": "09:00:00",
    "state_end": "13:00:00",
    "vip_start": "14:00:00",
    "vip_end": "16:00:00"
  }
]', 1),
('POST', '/legacy-api/get_patient_schedule', 'Get Patient Schedule', 'Ստանալ հիվանդի գրանցված այցերը', 'Returns the existing visits (appointments) of a patient, newest first. The patient is found by patient_ssn, or by patient_name + patient_surname + patient_middlename + patient_birthday. Only visible visits are returned, including cancelled and completed ones (see status). Send fields as application/x-www-form-urlencoded. Responses: 200 with a JSON array (empty if the patient has no visits); 403 with [{"status":"0","message":"..."}] if neither patient_ssn nor name + surname + birthday is sent. Requires header: Authorization: Bearer <static API token>.', 'Վերադարձնում է հիվանդի առկա այցերը (գրանցումները)՝ նորից հին։ Հիվանդը որոնվում է patient_ssn-ով կամ patient_name + patient_surname + patient_middlename + patient_birthday-ով։ Վերադարձվում են միայն տեսանելի այցերը՝ ներառյալ չեղարկվածները և ավարտվածները (տես status)։ Դաշտերն ուղարկել application/x-www-form-urlencoded ձևաչափով։ Պատասխան՝ 200 և JSON զանգված (դատարկ, եթե այցեր չկան)։ 403 և [{"status":"0","message":"..."}], եթե չի ուղարկվել ո՛չ patient_ssn, ո՛չ էլ անուն + ազգանուն + ծննդյան ամսաթիվ։ hospital_id-ն պարտադիր չէ (համատեղելիության համար, կանխադրված՝ 1)։ Պահանջվում է վերնագիր՝ Authorization: Bearer <static API token>։', '{"hospital_id": "string (optional) - Optional. Kept for compatibility with the multi-hospital API, default 1", "patient_ssn": "string (optional) - Required unless patient_name, patient_surname and patient_birthday are sent", "patient_name": "string (optional)", "patient_surname": "string (optional)", "patient_middlename": "string (optional) - Used together with patient_name, patient_surname and patient_birthday", "patient_birthday": "string (optional) - Format YYYY-MM-DD"}', '[
  {
    "id": 1,
    "hospital_id": "1",
    "hospital_name": "Hospital Name",
    "created_date": "2026-12-01 10:00:00",
    "visit_date": "2030-01-15 10:00:00",
    "visit_date_end": "2030-01-15 10:30:00",
    "visit_id": 2601,
    "type_of_visit_id": 1,
    "type_of_visit": "Consultation",
    "patient_ssn": "1000000002",
    "patient_document": "",
    "patient_name": "Test",
    "patient_surname": "Patient",
    "patient_middlename": "",
    "patient_birthday": "1990-01-01 00:00:00",
    "patient_gender": "M",
    "patient_phone_mobile": "+37499000000",
    "patient_mail": "",
    "patient_alergy": "",
    "complaints": "",
    "insurance_id": 0,
    "insurance_name": "",
    "insurance_policy_no": "",
    "global_service_id": 0,
    "global_service_name": "",
    "department_id": 1,
    "department_name": "Plastic surgery",
    "doctor_id": 56,
    "doctor_name": "Doctor Name",
    "doctor_ssn": "0001",
    "payment_type_id": 3,
    "payment_type_name": "",
    "branch_office_id": 1,
    "branch_office": "DST Բժշկական համալիր",
    "visit_confirmed_date": null,
    "is_mobile": 1,
    "tele_consultation_url": "https://jitsi.riot.im/...",
    "note": "",
    "have_a_referral": 0,
    "service_price": 0,
    "transaction_number": "",
    "payment_status_id": 0,
    "payment_refused": 0,
    "status": "Pending"
  }
]', 2),
('GET', '/legacy-api/get_doctor_free_time', 'Get Doctor Free Time', 'Ստանալ բժշկի ազատ ամսաթվերը և ժամերը', 'Returns the free dates and time slots of a doctor. Slots are built from the doctor''s weekly work schedule (work hours, split by duration_of_admission minutes, 1 = Monday ... 7 = Sunday) and exclude the break, blocked time (set_doctor_block_time), booked visits (not cancelled, not completed) and slots that already started. Only dates that have at least one free slot are returned. Default range: today and the next 13 days; the maximum range is 31 days. Responses: 200 with a JSON array (empty if there is no free time); 403 with [{"status":"0","message":"..."}] if parameters are incorrect. Requires header: Authorization: Bearer <static API token>. Example request: GET /legacy-api/get_doctor_free_time?doctor_ssn=0001&date_from=2030-01-14&date_to=2030-01-18', 'Վերադարձնում է բժշկի ազատ ամսաթվերը և ժամային սլոթերը։ Սլոթերը կառուցվում են բժշկի շաբաթական աշխատանքային գրաֆիկից (աշխատանքային ժամեր՝ բաժանված duration_of_admission րոպեների, 1 = երկուշաբթի ... 7 = կիրակի)՝ բացառելով ընդմիջումը, արգելափակված ժամանակը (set_doctor_block_time), գրանցված այցերը (չչեղարկված, չավարտված) և արդեն սկսված սլոթերը։ Վերադարձվում են միայն այն ամսաթվերը, որոնցում կա առնվազն մեկ ազատ սլոթ։ Կանխադրված միջակայք՝ այսօր և հաջորդ 13 օրերը, առավելագույնը՝ 31 օր։ Պատասխան՝ 200 և JSON զանգված (դատարկ, եթե ազատ ժամանակ չկա), 403 և [{"status":"0","message":"..."}]՝ սխալ պարամետրերի դեպքում։ Պահանջվում է վերնագիր՝ Authorization: Bearer <static API token>։ Հարցման օրինակ՝ GET /legacy-api/get_doctor_free_time?doctor_ssn=0001&date_from=2030-01-14&date_to=2030-01-18', '{"doctor_ssn": "string (required) - Doctor SSN, as in GET /get_hospital_doctors (user_ssn)", "date_from": "string (optional) - First date, format YYYY-MM-DD (default: today)", "date_to": "string (optional) - Last date, format YYYY-MM-DD (default: date_from + 13 days, at most 31 days after date_from)"}', '[
  {
    "date": "2030-01-15",
    "weekday": 2,
    "doctor_ssn": "0001",
    "slots": [
      {
        "start": "09:00",
        "end": "09:30"
      }
    ]
  }
]', 3)
) AS v(method, path, summary, summary_hy, description, description_hy, params, response_example, n)
WHERE NOT EXISTS (SELECT 1 FROM endpoints e WHERE e.method = v.method AND e.path = v.path);
