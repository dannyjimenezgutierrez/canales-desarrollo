<?php

namespace App\Http\Controllers;

use App\Extentions\Utils;
use App\Models\Clientesacceso;
use App\Models\exception_logs;
use App\Models\Persona;
use App\Models\PersonaDirecciones;
use App\Models\prime_trust_asset_deposit_trasaction;
use App\Models\prime_trust_asset_disbursement_trasaction;
use App\Models\prime_trust_asset_internal_trasaction;
use App\Models\prime_trust_audit;
use App\Models\prime_trust_contact_exception;
use App\Models\prime_trust_contact_kyc_exception;
use App\Models\prime_trust_crypto_assets;
use App\Models\prime_trust_crypto_tranfer_method;
use App\Models\prime_trust_cash_internal_trasaction;
use App\Models\prime_trust_deposit_trasaction;
use App\Models\prime_trust_file_contacts;
use App\Models\prime_trust_contacts;
use App\Mail\transferUpload;
use App\Models\prime_trust_external_trasaction;
use App\Models\prime_trust_support_files;
use App\Models\prime_trust_trade_trasaction;
use App\Models\prime_trust_cash_trasaction;
use App\Models\prime_trust_assets_trasactions;
use App\Models\sys_parametros;
use App\Models\tbl_cb_telefonos;
use App\Models\Tciudades;
use App\Models\Tpaises;
use App\Models\Tpersonasviculaciones;
use App\Models\Tpersonatelefonos;
use CURLFile;
use Hamcrest\Util;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use PHPUnit\Exception;
use Yajra\DataTables\DataTables;
use Codedge\Fpdf\Fpdf\Fpdf;


class PrimeTrustContactsController extends Controller
{

    public $title;
    public $description;
    public $privileges = [];

    function __construct()
    {
        $this->title = 'Prime Trust';
        $this->description = 'Listado de transferencias de Prime Trust';
        $this->privileges['pagar'] = true;
        $this->privileges['deposito'] = true;
        $this->privileges['retiro'] = true;
        $this->privileges['new_user'] = true;
        $this->privileges['delete_user'] = true;
        $this->privileges['check_documento'] = true;
        $this->privileges['quotes'] = true;
        $this->privileges['compra'] = true;
        $this->privileges['venta'] = true;
        $this->privileges['show_deposit'] = true;
        $this->privileges['tranfer_internal'] = true;
        $this->privileges['tranfer_external'] = true;
        $this->privileges['reporte_transaccion'] = true;

    }

    public function contactos()
    {
        $title = 'Prime Trust Customers';
        $description = '';
        $privileges = $this->privileges;
        return view('mods.PrimeTrust.contactos.index', compact('title', 'description', 'privileges'));
    }

    public function records(Request $request)
    {
        try {

            $model = prime_trust_contacts::select(DB::raw('*'))->where('subContact', 0);

            if ($request->d != null) {
                $desde = Carbon::createFromFormat("d.m.Y", $request->d);
                $model->where('prime_trust_contacts.created_at', '>=', $desde->format('Y-m-d 00:00:00'));
                $model->where('prime_trust_contacts.created_at', '<=', $desde->format('Y-m-d 23:59:59'));
            }

            return Datatables::of($model)->make();

        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'message' => 'Error a la hora de busqueda de contactods']);
        }
    }

    public function createContact($typeCreate)
    {
        $title = 'Crear Contacto ' . $typeCreate;

        $countries = Utils::paisesAutorizadosContactos();
        $regionsUs = Utils::regionesUS();

        $type = 'create';

        if ($typeCreate == 'Natural') {
            $route = route('Prime_trust.contactos.crear.agreement');
            return view('mods.PrimeTrust.contactos.natural.form', compact('title', 'type', 'countries', 'route', 'regionsUs'));
        } else if ($typeCreate == 'Company') {
            $title = 'Crear Empresa';
            $route = route('Prime_trust.contactos.crear.agreement');
            return view('mods.PrimeTrust.contactos.company.form', compact('title', 'type', 'countries', 'route', 'regionsUs'));
        }

        return response()->json(["ok" => false, "message" => "URL incorrecta"]);
    }

    public function contactAggrement(Request $request)
    {

        try {
            if (!isset($request->ebankUsers))
                throw new \Exception('No se relaciono con un usuario del ebanking');

            $primeUserExistente = prime_trust_contacts::where('cpbn_cod_cli', $request->ebankUsers)->first();

            if (isset($primeUserExistente))
                throw new \Exception('Ya existe un contacto de Prime Trust relacionado al usuario del Ebanking');

            if($request->type == 'company'){
                $date_birth =$request->date_birth;

            }else{

                $date_birth = Carbon::createFromFormat("d-m-Y", $request->date_birth)->format("Y-m-d");
            }

            $body['type'] = "account";

            $attributes = [];
            $attributes['account-type'] = 'custodial';
            $attributes['name'] = $request->alias . 's Account';
            $attributes['authorized-signature'] = $request->alias;

            $owner['contact-type'] = 'natural_person';

            if($request->type == 'company'){
                $owner['name'] = $request->name ;
            }else{
                $owner['name'] = $request->first_name . ' ' . $request->middle_name . ' ' .$request->last_name ;

            }

//            $owner['name'] = $request->name;
            $owner['email'] = $request->email;
            $owner['tax-id-number'] = $request->tax_id;
            $owner['tax-country'] = $request->tax_country;
            if (isset($request->tax_state)) {
                $owner['tax-state'] = $request->tax_state;
            }
            $owner['date-of-birth'] = $date_birth;
            $owner['sex'] = $request->sex ?? 'unspecified';

            $phone_number['country'] = $request->phone_country;
            $phone_number['number'] = $request->phone_number;
            if ($request->sms_text)
                $phone_number['sms'] = true;

            $primary_address['street-1'] = $request->street1;

            if (isset($request->street2)) {
                $primary_address['street-2'] = $request->street2;
            }

            $primary_address['postal-code'] = $request->postal_code;
            $primary_address['city'] = $request->city;
            $primary_address['region'] = $request->region;
            $primary_address['country'] = $request->country;

            $owner['primary-phone-number'] = $phone_number;
            $owner['primary-address'] = $primary_address;

            $attributes['owner'] = $owner;
            $body['attributes'] = $attributes;

            $data['data'] = $body;


            $header['Content-Type'] = 'application/json';
            $response = Utils::curl('/v2/agreement-previews', 'POST', json_encode($data), $header);

            //Validación de errores, el primero es error de prime y el segundo error de CURL o de codigo
            if (!isset($response['data'])) {
                if (isset($response['errors']))
                    throw new \Exception($response['errors'][0]['detail']);
                else {
                    throw new \Exception($response['message']);
                }
            }

            return response()->json(['ok' => true, 'contenido' => $response]);

        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }
    }

    public function createNaturalContact(Request $request)
    {

        try {

            if (!isset($request->ebankUsers))
                throw new \Exception('No se relaciono con un usuario del ebanking');

            $primeUserExistente = prime_trust_contacts::where('cpbn_cod_cli', $request->ebankUsers)->first();

            if (isset($primeUserExistente))
                throw new \Exception('Ya existe un contacto de Prime Trust relacionado al usuario del Ebanking');

            $date_birth = Carbon::createFromFormat("d-m-Y", $request->date_birth);

            $body['type'] = "account";

            $attributes = [];
            $attributes['account-type'] = 'custodial';
            $attributes['name'] = $request->first_name . ' ' . $request->middle_name . ' ' .$request->last_name . "'s Account";
            $attributes['authorized-signature'] = $request->first_name . ' ' . $request->middle_name . ' ' .$request->last_name ;

            $owner['contact-type'] = 'natural_person';
            $owner['first-name'] = $request->first_name;
            if($request->middle_name == null){
                $owner['middle-name'] = "";
            }else{
                $owner['middle-name'] = $request->middle_name;
            }
            $owner['last-name'] = $request->last_name;
            $owner['email'] = $request->email;
            $owner['date-of-birth'] = $date_birth->format("Y-m-d");;
            $owner['tax-id-number'] = $request->tax_id;
            $owner['tax-country'] = $request->tax_country;
            if (isset($request->tax_state)) {
                $owner['tax-state'] = strtoupper($request->tax_state);
            }
            $owner['sex'] = $request->sex;

            $phone_number['country'] = $request->phone_country;
            $phone_number['number'] = $request->phone_number;
            if (isset($request->sms_text)) {
                $phone_number['sms'] = true;
            } else {
                $phone_number['sms'] = false;
            }

            $primary_address['street-1'] = $request->street1;

            if (isset($request->street2))
                $primary_address['street-2'] = $request->street2;

            $primary_address['postal-code'] = $request->postal_code;
            $primary_address['city'] = $request->city;
            if($request->region != null){

                $primary_address['region'] = $request->region;
            }else{

                $primary_address['region'] = $request->region_select;
            }
            $primary_address['country'] = $request->country;

            $owner['primary-phone-number'] = $phone_number;
            $owner['primary-address'] = $primary_address;

            $attributes['owner'] = $owner;
            $body['attributes'] = $attributes;

            $data['data'] = $body;

            $header['Content-Type'] = 'application/json';
            $response = Utils::curl('/v2/accounts?include=contacts', 'POST', json_encode($data), $header);

            //Validación de errores, el primero es error de prime y el segundo error de CURL o de codigo
            if (!isset($response['data'])) {
                if (isset($response['errors']))
                    throw new \Exception($response['errors'][0]['detail']);
                else {
                    throw new \Exception($response['message']);
                }
            }

            $usuario = new prime_trust_contacts();
            $usuario->name =  $request->first_name . ' ' . $request->middle_name . ' ' .$request->last_name ;
            $usuario->first_name = $request->first_name;
            $usuario->middle_name = $request->middle_name;
            $usuario->last_name = $request->last_name;
            $usuario->alias = $response['data']['attributes']['name'];
            $usuario->account_id = $response['data']['id'];
            $usuario->account_number = $response['data']['attributes']['number'];
            $usuario->contact_id = $response['included'][0]['id'];
            $usuario->contact_type = $response['included'][0]['attributes']['contact-type'];
            $usuario->email = $response['included'][0]['attributes']['email'];
            $usuario->date_birth = $response['included'][0]['attributes']['date-of-birth'];
            $usuario->sex = $response['included'][0]['attributes']['sex'];
            $usuario->country_phone_number = $request->phone_country;
            $usuario->tax_number = $response['included'][0]['attributes']['tax-id-number'];
            $usuario->tax_country = $response['included'][0]['attributes']['tax-country'];
            $usuario->phone_number = $request->phone_number;
            if ($request->sms) {
                $usuario->sms_phone_number = 1;
            } else {
                $usuario->sms_phone_number = 0;
            }

            $usuario->address_street_1 = $request->street1;
            if (isset($request->street2))
                $usuario->address_street_2 = $request->street2;

            $usuario->address_postal_code = $request->postal_code;
            $usuario->address_city = $request->city;
            $usuario->address_region = $request->region;
            $usuario->address_postal_code = $request->postal_code;
            $usuario->address_country = $request->country;
            $usuario->status = 1;
            $usuario->aml_cleared = 0;
            $usuario->cip_cleared = 0;
            $usuario->created_at = Carbon::now();
            $usuario->subContact = 0;
            $usuario->cpbn_cod_cli = $request->ebankUsers;
            $webhookCreation = $this->createWebhook($usuario);

            if (!$webhookCreation['ok']) {
                $usuario->status = 7;
                throw new \Exception('An error occurs during the creation of the contact');
            }

            $usuario->save();

            $this->crear_auditoria(0, 'Creacion Del usuario Natural: ' . $usuario->name, 'NA');

            return response()->json(['ok' => true]);

        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }

    }

    public function createCompanyContact(Request $request)
    {


        try {


            $primeUserExistente = prime_trust_contacts::where('cpbn_cod_cli', $request->ebankUsers)->first();

            if (isset($primeUserExistente))
                throw new \Exception('Ya existe un contacto de Prime Trust relacionado al usuario del Ebanking');


            $arrayData = [];
            for($i=1; $i <= (int)$request->contactos; $i++ ){

                if($request->{'selectContact'.$i } == 'company'){
                    $region = '';
                    $regionTax = '';

                    if($request->{'region_contacto'.$i}){
                        $region = $request->{'region_contacto'.$i};
                    }else{
                        $region = $request->{'regions_contacto'.$i};
                    }


                    if($request->{'tax_state_contact'.$i }){

                        $regionTax ='';
                    }else{
                        $regionTax =$request->{'tax_state_contacto'.$i};

                    }
                    $arrayData [$i]= [
                        'contact-type' => 'company',
                        'name' => $request->{'name_contacto'.$i},
                        'label' => $request->{'alias_contacto'.$i},
                        'email' => $request->{'email_contacto'.$i},
                        'tax-id-number' => $request->{'tax_id_contacto'.$i },
                        'tax-country' => $request->{'tax_country_contacto'.$i},
                        'region-of-formation' => $request->{'region_formation_contacto'.$i },
                        'phone_country_contacto' => $request->{'phone_country_contacto'.$i },
                        'tax_state_contacto' => $regionTax,
                        'number' => $request->{'phone_number_contacto'.$i},
                        'sms' => $request->{'sms_text_contacto'.$i },
                        'street-1' => $request->{'street1_contacto'.$i },
                        'street-2' => $request->{'street2_contacto'.$i },
                        'postal-code' => $request->{'postal_code_contacto'.$i},
                        'region_formation_contacto' => $request->{'region_formation_contacto'.$i},
                        'city' => $request->{'city_contacto'.$i},
                        'region' => $region,
                        'country' => $request->{'country_contacto'.$i },
                        'percentage' => $request->{'percentage_contacto'.$i },
                        'authorized_signature' => $request->{'authorized_signature_contacto'.$i },
                    ];
                }else{

                    $region = '';
                    $regionTax = '';

                    if($request->{'address_region_contact'.$i}){
                        $region = $request->{'address_region_contact'.$i};
                    }else{
                        $region = $request->{'address_regions_contact'.$i};
                    }

                    if($request->{'tax_state_contact'.$i }){

                        $regionTax =$request->{'tax_state_contact'.$i};
                    }else{
                        $regionTax ='';

                    }
                    $arrayData  [$i]= [
                        'contact-type' => 'natural_person',
                        'name' => $request->{'name_contacto_company'.$i },
                        'email' => $request->{'email_contacto_company'.$i },
                        'label' => $request->{'cargo_contact_company'.$i },
                        'tax-id-number' => $request->{'tax_id_contact'.$i },
                        'tax-country' => $request->{'tax_country_contact'.$i },
                        'tax_state_contacto' => $regionTax,
                        'date-of-birth' => $request->{'date_birth'.$i },
                        'sex' => $request->{'sex_contact_company'.$i },
                        'phone_country_contacto' => $request->{'country_phone_contact'.$i},
                        'number' => $request->{'phone_number_contact'.$i},
                        'sms' => $request->{'sms_phone_number_contact'.$i},
                        'street-1' => $request->{'address_street_1_contact'.$i },
                        'street-2' => $request->{'address_street_2_contact'.$i },
                        'postal-code' => $request->{'address_postal_code_contact'.$i },
                        'city' => $request->{'address_city_contact'.$i},
                        'region' => $region,
                        'country' => $request->{'address_country_contact'.$i},
                        'percentage' => $request->{'percentage'.$i },

                    ];
                }

            }



            if (!isset($request->ebankUsers))
                throw new \Exception('No se relaciono con un usuario del ebanking');

            $primeUserExistente = prime_trust_contacts::where('cpbn_cod_cli', $request->ebankUsers)->first();

            if (isset($primeUserExistente))
                throw new \Exception('Ya existe un contacto de Prime Trust relacionado al usuario del Ebanking');


            //Contacto de la empresa
            $usuario = new prime_trust_contacts();
            $usuario->name = $request->name;
            $usuario->alias = $request->alias;
            $usuario->authorized_signature = $request->authorized_signature;
            $usuario->account_id = 'CPT'.rand(0,1000);
            $usuario->account_number = '';
            $usuario->contact_id = '';
            $usuario->contact_type = 'company';
            $usuario->email = $request->email;
            $usuario->sex = 'unspecified';
            $usuario->country_phone_number = $request->phone_country;
            $usuario->phone_number = $request->phone_number;
            $usuario->tax_number = $request->tax_id;
            $usuario->tax_country = $request->tax_country;
            $usuario->date_birth = $request->date_birth;

            if (isset($request->tax_state) && ($request->tax_country == 'US')) {
                $usuario->tax_state = $request->tax_state;
            }
            $usuario->region_formation = $request->region_formation;
            $usuario->subContact = 0;
            if (isset($request->sms_text)) {
                $usuario->sms_phone_number = 1;
            } else {
                $usuario->sms_phone_number = 0;
            }

            $usuario->address_street_1 = $request->street1;
            if (isset($request->street2))
                $usuario->address_street_2 = $request->street2;

            $usuario->address_postal_code = $request->postal_code;
            $usuario->address_city = $request->city;
            $usuario->address_region = $request->region;
            $usuario->address_country = $request->country;
            $usuario->status = 2;
            $usuario->aml_cleared = 0;
            $usuario->cip_cleared = 0;
            $usuario->created_at = Carbon::now();
            $usuario->cpbn_cod_cli = $request->ebankUsers;



            $usuario->save();

            //Contacto asociado

            if($request->contactos ==  null){

                if($request->selectContact1 == 'company'){

                    $relatedContactCreate = new prime_trust_contacts();
                    $relatedContactCreate->name = $request->name_contacto1;
                    $relatedContactCreate->alias = $request->name_contacto1 .' Related Contact of '. $request->name ;
                    $relatedContactCreate->account_id = $usuario->account_id;
                    $relatedContactCreate->account_number ='';
                    $relatedContactCreate->contact_id = '';
                    $relatedContactCreate->contact_type = 'company';
                    $relatedContactCreate->email = $request->email_contacto1;
                    $relatedContactCreate->sex =  '';
                    $relatedContactCreate->date_birth = null;
                    $relatedContactCreate->tax_number = $request->tax_id_contacto1;
                    $relatedContactCreate->tax_country = $request->tax_country_contacto1;
                    $relatedContactCreate->authorized_signature = $request->authorized_signature;
                    if (isset( $request->tax_country_contacto1) && ($request->tax_country_contacto1 == 'US')) {
                        $relatedContactCreate->tax_state = $request->tax_state_contacto1;
                    }
                    $relatedContactCreate->country_phone_number = $request->phone_country_contacto1;
                    $relatedContactCreate->phone_number = $request->phone_number_contacto1;
                    $relatedContactCreate->label = $request->phone_country_contacto1;
                    if (isset($request->sms_text_contacto1)) {
                        $relatedContactCreate->sms_phone_number = 1;
                    } else {
                        $relatedContactCreate->sms_phone_number = 0;
                    }

                    $relatedContactCreate->address_street_1 =$request->street1_contacto1;
                    if (isset($request->street2_contacto1))
                        $relatedContactCreate->address_street_2 = $request->street2_contacto1;

                    $relatedContactCreate->address_postal_code = $request->region_contacto1;
                    $relatedContactCreate->address_city = $request->region_contacto1;
                    $relatedContactCreate->address_region = $request->region_contacto1;
                    $relatedContactCreate->address_country = $request->country_contacto1;
                    $relatedContactCreate->account_roles = $request->account_roles;
                    $relatedContactCreate->status = 2;
                    $relatedContactCreate->aml_cleared = 0;
                    $relatedContactCreate->cip_cleared = 0;
                    $relatedContactCreate->created_at = Carbon::now();
                    $relatedContactCreate->subContact = 1;
                    $relatedContactCreate->percentage = $request->percentage1;
                    $relatedContactCreate->save();


                }else{
                    $relatedContactCreate = new prime_trust_contacts();
                    $relatedContactCreate->name = $request->name_contacto_company1;
                    $relatedContactCreate->alias = $request->name_contacto_company1 .' Related Contact of '. $request->name ;
                    $relatedContactCreate->account_id = $usuario->account_id;
                    $relatedContactCreate->account_number = '';
                    $relatedContactCreate->contact_id = '';
                    $relatedContactCreate->contact_type = 'natural_person';
                    $relatedContactCreate->email = $request->email_contacto_company1;
                    $relatedContactCreate->sex =  $request->sex_contact_company1;
                    $relatedContactCreate->date_birth = $request->date_birth1;
                    $relatedContactCreate->tax_number = $request->tax_id_contact1;
                    $relatedContactCreate->tax_country = $request->tax_country_contact1;
                    if (isset( $request->tax_country_contact1) && ($request->tax_country_contact1 == 'US')) {
                        $relatedContactCreate->tax_state = $request->tax_state_contact1;
                    }
                    $relatedContactCreate->country_phone_number = $request->country_phone_contact1;
                    $relatedContactCreate->phone_number = $request->phone_number_contact1;
                    $relatedContactCreate->label = $request->cargo_contact_company1;
                    if (isset($request->sms_phone_number_contact1)) {
                        $relatedContactCreate->sms_phone_number = 1;
                    } else {
                        $relatedContactCreate->sms_phone_number = 0;
                    }

                    $relatedContactCreate->address_street_1 = $request->address_street_1_contact1;
                    if (isset($request->address_street_2_contact1))
                        $relatedContactCreate->address_street_2 = $request->address_street_2_contact1;

                    $relatedContactCreate->address_postal_code = $request->address_postal_code_contact1;
                    $relatedContactCreate->address_city = $request->address_city_contact1;
                    if($request->address_region_contact1 == null){
                        $relatedContactCreate->address_region = $request->address_regions_contact1;
                    }else{
                        $relatedContactCreate->address_region = $request->address_region_contact1;
                    }
                    $relatedContactCreate->address_country = $request->address_country_contact1;
                    $relatedContactCreate->status = 2;
                    $relatedContactCreate->aml_cleared = 0;
                    $relatedContactCreate->cip_cleared = 0;
                    $relatedContactCreate->created_at = Carbon::now();
                    $relatedContactCreate->subContact = 1;
                    $relatedContactCreate->percentage = $request->percentage1;
                    $relatedContactCreate->save();


                }

            }else{

                for($i=1; $i <= count($arrayData); $i++ ){
                    if($arrayData[$i]['contact-type'] == 'company'){

                        $relatedContactCreate = new prime_trust_contacts();
                        $relatedContactCreate->name = $arrayData[$i]['name'];
                        $relatedContactCreate->authorized_signature = $arrayData[$i]['authorized_signature'];
                        $relatedContactCreate->alias =  $arrayData[$i]['name'] .' Related Contact of '. $request->name ;
                        $relatedContactCreate->account_id = $usuario->account_id;
                        $relatedContactCreate->account_number ='';
                        $relatedContactCreate->contact_id = '';
                        $relatedContactCreate->contact_type = 'company';
                        $relatedContactCreate->email = $arrayData[$i]['email'];
                        $relatedContactCreate->region_formation = $arrayData[$i]['region_formation_contacto'];
                        $relatedContactCreate->sex =  '';
                        $relatedContactCreate->date_birth = Carbon::now();
                        $relatedContactCreate->tax_number = $arrayData[$i]['tax-id-number'];
                        $relatedContactCreate->tax_country = $arrayData[$i]['tax-country'];
                        if (isset( $arrayData[$i]['tax-country']) && ($arrayData[$i]['tax-country'] == 'US')) {
                            $relatedContactCreate->tax_state = $arrayData[$i]['tax_state_contacto'];
                        }
                        $relatedContactCreate->country_phone_number = $arrayData[$i]['phone_country_contacto'];
                        $relatedContactCreate->phone_number = $arrayData[$i]['number'];
                        $relatedContactCreate->label = $arrayData[$i]['label'];
                        if (isset($arrayData[$i]['sms'])) {
                            $relatedContactCreate->sms_phone_number = 1;
                        } else {
                            $relatedContactCreate->sms_phone_number = 0;
                        }

                        $relatedContactCreate->address_street_1 = $arrayData[$i]['street-1'];
                        if (isset($arrayData[$i]['street-2']))
                            $relatedContactCreate->address_street_2 = $arrayData[$i]['street-2'];

                        $relatedContactCreate->address_postal_code = $arrayData[$i]['postal-code'];
                        $relatedContactCreate->address_city = $arrayData[$i]['city'];
                        $relatedContactCreate->address_region = $arrayData[$i]['region'];
                        $relatedContactCreate->address_country = $arrayData[$i]['country'];
                        $relatedContactCreate->status = 2;
                        $relatedContactCreate->aml_cleared = 0;
                        $relatedContactCreate->cip_cleared = 0;
                        $relatedContactCreate->created_at = Carbon::now();
                        $relatedContactCreate->subContact = 1;
                        $relatedContactCreate->percentage = $arrayData[$i]['percentage'];
                        $relatedContactCreate->save();


                    }else{
                        $relatedContactCreate = new prime_trust_contacts();
                        $relatedContactCreate->name = $arrayData[$i]['name'];
                        $relatedContactCreate->alias =  $arrayData[$i]['name'] .' Related Contact of '. $request->name ;
                        $relatedContactCreate->account_id = $usuario->account_id;
                        $relatedContactCreate->account_number = '';
                        $relatedContactCreate->contact_id = '';
                        $relatedContactCreate->contact_type = 'natural_person';
                        $relatedContactCreate->email = $arrayData[$i]['email'];
                        $relatedContactCreate->sex =  $arrayData[$i]['sex'];
                        $relatedContactCreate->date_birth = $arrayData[$i]['date-of-birth'];
                        $relatedContactCreate->tax_number = $arrayData[$i]['tax-id-number'];
                        $relatedContactCreate->tax_country = $arrayData[$i]['tax-country'];
                        if (isset( $arrayData[$i]['tax-country']) && ($arrayData[$i]['tax-country'] == 'US')) {
                            $relatedContactCreate->tax_state = $arrayData[$i]['tax_state_contacto'];
                        }
                        $relatedContactCreate->country_phone_number = $arrayData[$i]['phone_country_contacto'];
                        $relatedContactCreate->phone_number = $arrayData[$i]['number'];
                        $relatedContactCreate->label = $arrayData[$i]['label'];
                        if (isset($arrayData[$i]['sms'])) {
                            $relatedContactCreate->sms_phone_number = 1;
                        } else {
                            $relatedContactCreate->sms_phone_number = 0;
                        }

                        $relatedContactCreate->address_street_1 = $arrayData[$i]['street-1'];
                        if (isset($arrayData[$i]['street-2']))
                            $relatedContactCreate->address_street_2 = $arrayData[$i]['street-2'];

                        $relatedContactCreate->address_postal_code = $arrayData[$i]['postal-code'];
                        $relatedContactCreate->address_city = $arrayData[$i]['city'];
                        $relatedContactCreate->address_region = $arrayData[$i]['region'];
                        $relatedContactCreate->address_country = $arrayData[$i]['country'];
                        $relatedContactCreate->status = 2;
                        $relatedContactCreate->aml_cleared = 0;
                        $relatedContactCreate->cip_cleared = 0;
                        $relatedContactCreate->created_at = Carbon::now();
                        $relatedContactCreate->subContact = 1;
                        $relatedContactCreate->percentage = $arrayData[$i]['percentage'];
                        $relatedContactCreate->save();


                    }

                }
            }


            //TODO: BORRAR CODIGO COMENTADO
//            $relatedContactCreate = new prime_trust_contacts();
//            $relatedContactCreate->name = $response['included'][1]['attributes']['name'];
//            $relatedContactCreate->alias = $response['data']['attributes']['name'] . ' Related Contact';
//            $relatedContactCreate->account_id = $response['data']['id'];
//            $relatedContactCreate->account_number = $response['data']['attributes']['number'];
//            $relatedContactCreate->contact_id = $response['included'][1]['id'];
//            $relatedContactCreate->contact_type = $response['included'][1]['attributes']['contact-type'];
//            $relatedContactCreate->email = $response['included'][1]['attributes']['email'];
//            $relatedContactCreate->sex = $response['included'][1]['attributes']['sex'];
//            $relatedContactCreate->date_birth = $response['included'][1]['attributes']['date-of-birth'];
//            $relatedContactCreate->tax_number = $response['included'][1]['attributes']['tax-id-number'];
//            $relatedContactCreate->tax_country = $response['included'][1]['attributes']['tax-country'];
//            if (isset($request->tax_state_contact) && ($request->tax_country_contact == 'US')) {
//                    $relatedContactCreate->tax_state = $response['included'][1]['attributes']['tax-state'];
//                }
//            $relatedContactCreate->country_phone_number = $request->country_phone_contact;
//            $relatedContactCreate->phone_number = $request->phone_number_contact;
//            $relatedContactCreate->label = $request->cargo_contact_company;
//            if (isset($request->sms_phone_number_contact)) {
//                $relatedContactCreate->sms_phone_number = 1;
//            } else {
//                $relatedContactCreate->sms_phone_number = 0;
//            }
//
//            $relatedContactCreate->address_street_1 = $request->address_street_1_contact;
//            if (isset($request->address_street_2_contact))
//                $relatedContactCreate->address_street_2 = $request->address_street_2_contact;
//
//            $relatedContactCreate->address_postal_code = $request->address_postal_code_contact;
//            $relatedContactCreate->address_city = $request->address_city_contact;
//            $relatedContactCreate->address_region = $request->address_region_contac;
//            $relatedContactCreate->address_country = $request->address_country_contact;
//            $relatedContactCreate->status = 1;
//            $relatedContactCreate->aml_cleared = 0;
//            $relatedContactCreate->cip_cleared = 0;
//            $relatedContactCreate->created_at = Carbon::now();
//            $relatedContactCreate->subContact = 1;
//            $relatedContactCreate->save();


//            $relatedContactCreate->relationship_id = $response['data'][0]['id'];
//            $relatedContactCreate->percentage = $response['data'][0]['attributes']['percent-ownership'];
//            $relatedContactCreate->save();

            $this->crear_auditoria(0, 'Creacion Del usuario Juridico: ' . $usuario->name, 'NA');
            return response()->json(['ok' => true]);

        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage(), 'line'=> $e->getLine()]);
        }

    }

    public function createWebhook($contact)
    {
        try {
            $body['type'] = "webhook-configs";

            //Si es local se envian las peticiones al pipedream de pruebas
            if (env('APP_ENV') == 'local')
                $attributes['url'] = 'https://71fe2ef94a4cdbc557609a694ee376ab.m.pipedream.net';
            else {
                $attributes['url'] = env('WEBHOOK_POINTER').'/api/webohook/' . $contact->contact_id;

            }

            $attributes['account-id'] = $contact->account_id;

            $body['attributes'] = $attributes;
            $data['data'] = $body;

            $header['Content-Type'] = 'application/json';

            $response = Utils::curl('/v2/webhook-configs', 'POST', json_encode($data), $header);

            //Validación de errores, el primero es error de prime y el segundo error de CURL o de codigo
            if (!isset($response['data'])) {
                if (isset($response['errors']))
                    throw new \Exception($response['errors'][0]['detail']);
                else {
                    throw new \Exception($response['message']);
                }
            }

            return ['ok' => true];
        } catch (\Exception $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    public function editContact($id)
    {
        try {

            $contact = prime_trust_contacts::find($id);

            $type = 'edit';

            $countries = Utils::paisesAutorizadosContactos();
            $regionsUs = Utils::regionesUS();

            if ($contact->contact_type == 'natural_person') {
                $route = route('Prime_trust.contactos.edit.cuenta.natural') . '/' . $id;
                $title = 'Editar Persona Natural';
                return view('mods.PrimeTrust.contactos.natural.form', compact('route', 'title', 'type', 'contact', 'countries', 'regionsUs'));
            } else {
                $related = prime_trust_contacts::where('account_id', '=', $contact->account_id)->where('id', '!=', $contact->id)->first();
                $route = route('Prime_trust.contactos.edit.cuenta.company') . '/' . $id;
                $title = 'Editar Compañia';
                return view('mods.PrimeTrust.contactos.company.formEdit', compact('route', 'countries', 'type', 'title', 'contact', 'related', 'regionsUs'));
            }
        } catch (\Exception $e) {
            $message = $e->getMessage();
            return view('mods.PrimeTrust.errorModal',compact('message'));
        }
    }

    public function editNaturalContact(Request $request, $id)
    {
        try {

            $usuario = prime_trust_contacts::find($id);
            if (!isset($usuario)) {
                throw new \Exception('Usario no encontrado');
            }

            $body['type'] = "contacts";

            $attributes = [];

            $date_birth = Carbon::createFromFormat("d-m-Y", $request->date_birth);

            $attributes['name'] = $request->first_name . ' ' . $request->middle_name . ' ' .$request->last_name;
            $attributes['first-name'] = $request->first_name;
            $attributes['middle-name'] = $request->middle_name;
            $attributes['last-name'] = $request->last_name;
            $attributes['authorized-signature'] = $request->name;
            $attributes['email'] = $request->email;
            if (isset($request->label))
                $attributes['label'] = $request->label;
            $attributes['date-of-birth'] = $date_birth->format("Y-m-d");
            $attributes['tax-id-number'] = $request->tax_id;
            $attributes['tax-country'] = $request->tax_country;
            if (isset($request->tax_state) && ($request->tax_country == 'US')) {
                $attributes['tax-state'] = strtoupper($request->tax_state);
            }
            $attributes['sex'] = $request->sex;

            $phone_number['country'] = $request->phone_country;
            $phone_number['number'] = $request->phone_number;
            if ($request->sms_text)
                $phone_number['sms'] = true;

            $primary_address['street-1'] = $request->street1;

            if (isset($request->street2))
                $primary_address['street-2'] = $request->street2;

            $primary_address['postal-code'] = $request->postal_code;
            $primary_address['city'] = $request->city;
            $primary_address['region'] = $request->region;
            $primary_address['country'] = $request->country;

            $attributes['primary-phone-number'] = $phone_number;
            $attributes['primary-address'] = $primary_address;

            $body['attributes'] = $attributes;

            $data['data'] = $body;

            $header['Content-Type'] = 'application/json';

            $response = Utils::curl('/v2/contacts/' . $usuario->contact_id, 'PATCH', json_encode($data), $header);

            //Validación de errores, el primero es error de prime y el segundo error de CURL o de codigo
            if (!isset($response['data'])) {
                if (isset($response['errors']))
                    throw new \Exception($response['errors'][0]['detail']);
                else {
                    throw new \Exception($response['message']);
                }
            }

            $usuario->name = $request->first_name . ' ' . $request->middle_name . ' ' .$request->last_name;
            $usuario->first_name = $request->first_name;
            $usuario->middle_name = $request->middle_name;
            $usuario->last_name = $request->last_name;
            $usuario->email = $response['data']['attributes']['email'];
            $usuario->date_birth = $response['data']['attributes']['date-of-birth'];
            $usuario->sex = $response['data']['attributes']['sex'];
            $usuario->country_phone_number = $request->phone_country;
            $usuario->tax_number = $response['data']['attributes']['tax-id-number'];
            $usuario->tax_country = $response['data']['attributes']['tax-country'];
            if (isset($request->tax_state) && ($request->tax_country == 'US')) {
                $usuario->tax_state = strtoupper($request->tax_state);
            }else if(isset($usuario->tax_state)){
                $usuario->tax_state = null;
            }
            if (isset($request->label))
                $usuario->label = $request->label;
            $usuario->phone_number = $request->phone_number;
            if ($request->sms) {
                $usuario->sms_phone_number = 1;
            } else {
                $usuario->sms_phone_number = 0;
            }

            $usuario->address_street_1 = $request->street1;
            if (isset($request->street2))
                $usuario->address_street_2 = $request->street2;

            $usuario->address_postal_code = $request->postal_code;
            $usuario->address_city = $request->city;
            $usuario->address_region = $request->region;
            $usuario->address_postal_code = $request->postal_code;
            $usuario->address_country = $request->country;

            $usuario->save();
            //Reviso si el usuario es un sub-usuario de una empresa y si el cargo o el porcentage cambiaron
            if ($usuario->subContact){

                $primeUser = prime_trust_contacts::where('account_id',$usuario->account_id)->where('subContact',0)->first();

                if (!isset($primeUser))
                    throw new \Exception('Error en la modificiación de la relación con la cuenta principal');

                //Si el usuario no tiene una relación ya establecida, se crea
                if (!isset($usuario->relationship_id)) {
                    //Creación de la relación
                    $attributes = [];
                    $attributes['label'] = $usuario->label;
                    if (isset($request->percentage) && $request->percentage != '')
                        $attributes['percent-ownership'] = $request->percentage == 0 ? null : $request->percentage;
                    $attributes['from-contact-id'] = $primeUser->contact_id;
                    $attributes['to-contact-id'] = $usuario->contact_id;

                    $body = [];
                    $body['type'] = "contact-relationships";
                    $body['attributes'] = $attributes;

                    $data = [];
                    $data['data'] = $body;

                    $header['Content-Type'] = 'application/json';
                    $response = Utils::curl('/v2/contact-relationships', 'POST', json_encode($data), $header);

                    //Validación de errores, el primero es error de prime y el segundo error de CURL o de codigo
                    if (!isset($response['data'])) {
                        if (isset($response['errors']))
                            throw new \Exception($response['errors'][0]['detail']);
                        else {
                            throw new \Exception($response['message']);
                        }
                    }

                    $usuario->relationship_id = $response['data']['id'];


                }else{
                    //Si el usuario ya tiene una relación establecida, se aplica un patch
                    $attributes = [];
                    $attributes['label'] = $request->label;
                    if (isset($request->percentage) && $request->percentage != '')
                        $attributes['percent-ownership'] = $request->percentage == 0 ? null : $request->percentage;

                    $body = [];
                    $body['type'] = "contact-relationships";
                    $body['attributes'] = $attributes;

                    $data = [];
                    $data['data'] = $body;

                    $header['Content-Type'] = 'application/json';
                    $response = Utils::curl('/v2/contact-relationships/'.$usuario->relationship_id, 'PATCH', json_encode($data), $header);

                    //Validación de errores, el primero es error de prime y el segundo error de CURL o de codigo
                    if (!isset($response['data'])) {
                        if (isset($response['errors']))
                            throw new \Exception($response['errors'][0]['detail']);
                        else {
                            throw new \Exception($response['message']);
                        }
                    }
                }

                $usuario->percentage = $response['data']['attributes']['percent-ownership'];
                $usuario->save();
            }

            $this->crear_auditoria(0, 'Edicion Del usuario Natural: ' . $usuario->name, 'NA');


            return response()->json(['ok' => true]);

        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }

    }

    public function searchNamesEbanking(Request $request)
    {
        try {
            if (!isset($request->text)) {
                throw new \Exception('No se proporciono texto para la busqueda');
            }

            $usersEbanking = Clientesacceso::where('acceso_nombres', 'like', '%' . $request->text . '%')->limit(499)->get();

            return response()->json(["ok" => true, 'users' => $usersEbanking]);

        } catch (\Exception $e) {
            return response()->json(["ok" => false, "message" => $e->getMessage()]);
        }
    }

    public function searchInfoEbanking($codId)
    {
        try {
            $u = Persona::where('CPERSONA', $codId)->where('FHASTA', Utils::FNCFHASTA())->first();
            if (!isset($u)) {
                throw new \Exception('No se encontro al usuario solicitado');
            }
            $correo = PersonaDirecciones::where('CPERSONA', $codId)->where('CTIPODIRECCION', 'CE')->where('FHASTA', Utils::FNCFHASTA())->first();
            $direccion = PersonaDirecciones::where('CPERSONA', $u->cpersona)->where('FHASTA', Utils::FNCFHASTA())->whereIn('CTIPODIRECCION', ['HA', 'DO', 'OF', 'MA'])->first();
            $ciudad = Tciudades::where('CCIUDAD', $direccion->cciudad)->first();
            $pais = Tpaises::where('CPAIS', $direccion->cpais)->first();
            $tlf = tbl_cb_telefonos::where('CPERSONA', $u->cpersona)->where('FHASTA',Utils::FNCFHASTA())->first();

            $info = [
                'persona' => $u,
                'correo' => $correo,
                'direccion' => $direccion,
                'ciudad' => $ciudad,
                'pais' => $pais,
                'telefono' => $tlf
            ];

            if ($u->ctipopersona == 'JUR') {
                //REPRESENTANTE LEGAL
                $vinculacion = Tpersonasviculaciones::where('CPERSONA', $codId)->where('FHASTA', Utils::FNCFHASTA())->first();
                $repre = Persona::where('CPERSONA', $vinculacion->cpersona_vinculada)->where('FHASTA', Utils::FNCFHASTA())->first();
                $direccion_repre = PersonaDirecciones::where('CPERSONA', $repre->cpersona)->where('FHASTA', Utils::FNCFHASTA())->whereIn('CTIPODIRECCION', ['HA', 'DO', 'OF', 'MA'])->first();
                $correo_repre = PersonaDirecciones::where('CPERSONA', $repre->acceso_cod_cli)->whereIn('CTIPODIRECCION', ['CE', 'CS'])->where('FHASTA', Utils::FNCFHASTA())->first();
                $ciudad_repre = Tciudades::where('CCIUDAD', $direccion_repre->cciudad)->first();
                $pais_repre = Tpaises::where('CPAIS', $direccion_repre->cpais)->first();
                $tlf_repre = tbl_cb_telefonos::where('CPERSONA', $repre->cpersona)->where('FHASTA', Utils::FNCFHASTA())->first();

                $info['vinculado'] = $repre;
                $info['direccion_repre'] = $direccion_repre;
                $info['correo_repre'] = $correo_repre;
                $info['ciudad_repre'] = $ciudad_repre;
                $info['pais_repre'] = $pais_repre;
                $info['tlf_repre'] = $tlf_repre;
            }

            return response()->json(["ok" => true, 'information' => $info]);

        } catch (\Exception $e) {
            return response()->json(["ok" => true, 'message' => $e->getMessage()]);
        }
    }

    public function funding_sandbox($id)
    {
        try {
            $model = prime_trust_contacts::find($id);

            $body['type'] = "accounts";

            $attributes['amount'] = 50000;

            $body['attributes'] = $attributes;

            $data['data'] = $body;

            $header['Content-Type'] = 'application/json';

            $response = Utils::curl(('/v2/accounts/' . ($model->account_id) . '/sandbox/fund'), 'POST', json_encode($data), $header);

            if (!isset($response['data'])) {
                if (isset($response['errors']))
                    throw new \Exception($response['errors'][0]['detail']);
                else {
                    throw new \Exception($response['message']);
                }
            }

            return response()->json(['ok' => true]);

        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }
    }

    public function editCompanyContact(Request $request, $id)
    {

        try {



            $date_birth = Carbon::createFromFormat('d-m-Y', $request->date_birth)->format('Y-m-d');

            $usuario = prime_trust_contacts::find($id);
            //Contacto de la empresa
            $usuario->name = $request->name;
            $usuario->alias = $request->alias;
            $usuario->email = $request->email;
            $usuario->country_phone_number = $request->phone_country;
            $usuario->authorized_signature = $request->authorized_signature;
            $usuario->phone_number = $request->phone_number;
            $usuario->tax_number = $request->tax_id;
            $usuario->tax_country = $request->tax_country;
            $usuario->region_formation = $request->region_formation;
            $usuario->date_birth = $date_birth;

            if (isset($request->tax_state) && ($request->tax_country == 'US')) {
                $usuario->tax_state = $request->tax_state;
            }
            $usuario->subContact = 0;
            if (isset($request->sms_text)) {
                $usuario->sms_phone_number = 1;
            } else {
                $usuario->sms_phone_number = 0;
            }

            $usuario->address_street_1 = $request->street1;
            if (isset($request->street2))
                $usuario->address_street_2 = $request->street2;

            $usuario->address_postal_code = $request->postal_code;
            $usuario->address_city = $request->city;
            $usuario->address_region = $request->region;
            $usuario->address_country = $request->country;

            $usuario->save();

//
//
//            if (!isset($usuario)) {
//                throw new \Exception('Usario no encontrado');
//            }
//
//            $body['type'] = "contacts";
//
//            $attributes = [];
//            $attributes['authorized-signature'] = $request->name_contacto_company;
//
//            //Información de la empresa
//            $attributes['name'] = $request->name;
//            $attributes['email'] = $request->email;
//            $attributes['tax-id-number'] = $request->tax_id;
//            $attributes['tax-country'] = $request->tax_country;
//            if (isset($request->tax_state)  && ($request->tax_country == 'US')) {
//                $attributes['tax-state'] = strtoupper($request->tax_state);
//            }
//            $attributes['region-of-formation'] = $request->region_formation;
//
//            $phone_number['country'] = $request->phone_country;
//            $phone_number['number'] = $request->phone_number;
//            if (isset($request->sms_text))
//                $phone_number['sms'] = true;
//            else {
//                $phone_number['sms'] = false;
//            }
//
//            $primary_address['street-1'] = $request->street1;
//
//            if (isset($request->street2))
//                $primary_address['street-2'] = $request->street2;
//
//            $primary_address['postal-code'] = $request->postal_code;
//            $primary_address['city'] = $request->city;
//            $primary_address['region'] = $request->region;
//            $primary_address['country'] = $request->country;
//
//            $attributes['primary-phone-number'] = $phone_number;
//            $attributes['primary-address'] = $primary_address;
//
//            $body['attributes'] = $attributes;
//
//            $data['data'] = $body;
//
//            $header['Content-Type'] = 'application/json';
//
//            $response = Utils::curl('/v2/contacts/' . $usuario->contact_id, 'PATCH', json_encode($data), $header);
//
//            //Validación de errores, el primero es error de prime y el segundo error de CURL o de codigo
//            if (!isset($response['data'])) {
//                if (isset($response['errors']))
//                    throw new \Exception($response['errors'][0]['detail']);
//                else {
//                    throw new \Exception($response['message']);
//                }
//            }
//
//            //Contacto de la empresa
//            $usuario->name = $response['data']['attributes']['name'];
//            $usuario->email = $response['data']['attributes']['email'];
//            $usuario->country_phone_number = $request->phone_country;
//            $usuario->phone_number = $request->phone_number;
//            $usuario->tax_number = $response['data']['attributes']['tax-id-number'];
//            $usuario->tax_country = $response['data']['attributes']['tax-country'];
//            if (isset($request->tax_state) && ($request->tax_country == 'US')) {
//                $usuario->tax_state = strtoupper($request->tax_state);
//            }else if(isset($usuario->tax_state)){
//                $usuario->tax_state = null;
//            }
//            $usuario->region_formation = $request->region_formation;
//            $usuario->subContact = 0;
//            if (isset($request->sms_text)) {
//                $usuario->sms_phone_number = 1;
//            } else {
//                $usuario->sms_phone_number = 0;
//            }
//
//            $usuario->address_street_1 = $request->street1;
//            if (isset($request->street2))
//                $usuario->address_street_2 = $request->street2;
//
//            $usuario->address_postal_code = $request->postal_code;
//            $usuario->address_city = $request->city;
//            $usuario->address_region = $request->region;
//            $usuario->address_country = $request->country;
//            $usuario->save();
//
//            $usuario = prime_trust_contacts::where('account_id', '=', $usuario->account_id)->where('id', '!=', $usuario->id)->first();
//            if (!isset($usuario)) {
//                throw new \Exception('Usario no encontrado');
//            }
//
//            //Modifciacion del contacto asociado
//            $body = [];
//
//            $body['type'] = "contacts";
//
//            $attributes = [];
//
//            $date_birth = Carbon::createFromFormat("d-m-Y", $request->date_birth);
//
//            $attributes['name'] = $request->name_contacto_company;
//            $attributes['authorized-signature'] = $request->name_contacto_company;
//            $attributes['email'] = $request->email_contacto_company;
//            $attributes['date-of-birth'] = $date_birth->format("Y-m-d");
//            $attributes['tax-id-number'] = $request->tax_id_contact;
//            $attributes['tax-country'] = $request->tax_country_contact;
//            if (isset($request->tax_state_contact)  && ($request->tax_country_contact == 'US')) {
//                $attributes['tax-state'] = strtoupper($request->tax_state_contact);
//            }
//            $attributes['sex'] = $request->sex_contact_company;
//            $attributes['label'] = $request->cargo_contact_company;
//
//            $phone_number = [];
//
//            $phone_number['country'] = $request->country_phone_contact;
//            $phone_number['number'] = $request->phone_number_contact;
//            if ($request->sms_phone_number_contact)
//                $phone_number['sms'] = true;
//
//            $primary_address = [];
//
//            $primary_address['street-1'] = $request->address_street_1_contact;
//
//            if (isset($request->address_street_2_contact))
//                $primary_address['street-2'] = $request->address_street_2_contact;
//
//            $primary_address['postal-code'] = $request->address_postal_code_contact;
//            $primary_address['city'] = $request->address_city_contact;
//            $primary_address['region'] = $request->address_region_contac;
//            $primary_address['country'] = $request->address_country_contact;
//
//            $attributes['primary-phone-number'] = $phone_number;
//            $attributes['primary-address'] = $primary_address;
//
//            $body['attributes'] = $attributes;
//
//            $data['data'] = $body;
//
//            $header['Content-Type'] = 'application/json';
//
//            $response = Utils::curl('/v2/contacts/' . $usuario->contact_id, 'PATCH', json_encode($data), $header);
//
//            //Validación de errores, el primero es error de prime y el segundo error de CURL o de codigo
//            if (!isset($response['data'])) {
//                if (isset($response['errors']))
//                    throw new \Exception($response['errors'][0]['detail']);
//                else {
//                    throw new \Exception($response['message']);
//                }
//            }
//
////            Contacto asociado
//            $usuario->name = $response['data']['attributes']['name'];
//            $usuario->email = $response['data']['attributes']['email'];
//            $usuario->sex = $response['data']['attributes']['sex'];
//            $usuario->date_birth = $response['data']['attributes']['date-of-birth'];
//            $usuario->tax_number = $response['data']['attributes']['tax-id-number'];
//            $usuario->tax_country = $response['data']['attributes']['tax-country'];
//            if (isset($request->tax_state_contact)) {
//                $usuario->tax_state = strtoupper($request->tax_state_contact);
//            }else if(isset($usuario->tax_state)){
//                $usuario->tax_state = null;
//            }
//
//            $usuario->country_phone_number = $request->country_phone_contact;
//            $usuario->phone_number = $request->phone_number_contact;
//            $usuario->label = $request->cargo_contact_company;
//            if (isset($request->sms_phone_number_contact)) {
//                $usuario->sms_phone_number = 1;
//            } else {
//                $usuario->sms_phone_number = 0;
//            }
//
//            $usuario->address_street_1 = $request->address_street_1_contact;
//            if (isset($request->address_street_2_contact))
//                $usuario->address_street_2 = $request->address_street_2_contact;
//
//            $usuario->address_postal_code = $request->address_postal_code_contact;
//            $usuario->address_city = $request->address_city_contact;
//            $usuario->address_region = $request->address_region_contac;
//            $usuario->address_country = $request->address_country_contact;
//            $usuario->save();
//
//            //Reviso si el usuario es un sub-usuario de una empresa y si el cargo o el porcentage cambiaron
//            if ($usuario->subContact ){
//
//                $primeUser = prime_trust_contacts::where('account_id',$usuario->account_id)->where('subContact',0)->first();
//
//                if (!isset($primeUser))
//                    throw new \Exception('Error en la modificiación de la relación con la cuenta principal');
//
//                //Si el usuario no tiene una relación ya establecida, se crea
//                if (!isset($usuario->relationship_id)) {
//                    //Creación de la relación
//                    $attributes = [];
//                    $attributes['label'] = $usuario->label;
//                    if (isset($request->percentage) && $request->percentage != '')
//                        $attributes['percent-ownership'] = $request->percentage == 0 ? null : $request->percentage;
//                    $attributes['from-contact-id'] = $primeUser->contact_id;
//                    $attributes['to-contact-id'] = $usuario->contact_id;
//
//                    $body = [];
//                    $body['type'] = "contact-relationships";
//                    $body['attributes'] = $attributes;
//
//                    $data = [];
//                    $data['data'] = $body;
//
//                    $header['Content-Type'] = 'application/json';
//                    $response = Utils::curl('/v2/contact-relationships', 'POST', json_encode($data), $header);
//
//                    //Validación de errores, el primero es error de prime y el segundo error de CURL o de codigo
//                    if (!isset($response['data'])) {
//                        if (isset($response['errors']))
//                            throw new \Exception($response['errors'][0]['detail']);
//                        else {
//                            throw new \Exception($response['message']);
//                        }
//                    }
//
//                    $usuario->relationship_id = $response['data']['id'];
//
//
//                }else{
//                    //Si el usuario ya tiene una relación establecida, se aplica un patch
//                    $attributes = [];
//                    $attributes['label'] = $request->label;
//                    if (isset($request->percentage) && $request->percentage != '')
//                        $attributes['percent-ownership'] = $request->percentage == 0 ? null : $request->percentage;
//
//                    $body = [];
//                    $body['type'] = "contact-relationships";
//                    $body['attributes'] = $attributes;
//
//                    $data = [];
//                    $data['data'] = $body;
//
//                    $header['Content-Type'] = 'application/json';
//                    $response = Utils::curl('/v2/contact-relationships/'.$usuario->relationship_id, 'PATCH', json_encode($data), $header);
//
//                    //Validación de errores, el primero es error de prime y el segundo error de CURL o de codigo
//                    if (!isset($response['data'])) {
//                        if (isset($response['errors']))
//                            throw new \Exception($response['errors'][0]['detail']);
//                        else {
//                            throw new \Exception($response['message']);
//                        }
//                    }
//                }
//
//                $usuario->percentage = $response['data']['attributes']['percent-ownership'];
//                $usuario->save();
//            }

            $this->crear_auditoria(0, 'Edicion Del usuario Juridico: ' . $usuario->name, 'NA');


            return response()->json(['ok' => true]);

        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }

    }

    public function modalDocumentos($id)
    {

        $userPrime = prime_trust_contacts::select('contact_type','account_id')->find($id);

        $title = 'Subida de Documentos';

        $countries = Utils::paisesAutorizadosContactos();

        $types = [
            'Licencia de Conducir' => 'drivers_license',
            'Identificacion Emitida por Pais' => 'government_id',
            'Pasaporte' => 'passport',
            'Permiso de Residencia' => 'residence_permit',
            'Factura de servicios publicos' => 'utility_bill',
            'Otro' => 'other'
        ];

        $relatedContacts = prime_trust_contacts::where('account_id',$userPrime->account_id)->where('subContact',1)->get();

        $related = [];
        foreach ($relatedContacts as $contactRelated){
            $related[$contactRelated->name] = $contactRelated->contact_id;
        }

        $relatedContacts = $related;
        return view('mods.PrimeTrust.contactos.documents', compact('title', 'userPrime', 'types', 'id', 'countries','relatedContacts'));
    }

    public function upload_documents(Request $request)
    {

        try {
            $user = prime_trust_contacts::find($request->id);

            if ($request->file_to == 'contacto' && $user->contact_type == 'company') {
                $contactCompany = $user;
                $user = prime_trust_contacts::where('account_id',$user->account_id)->where('contact_id', $request->id_contact_related)->where('subContact', 1)->first();
                if (!isset($user)) {
                    throw new \Exception('No se encontro al subusuario');
                }

            }

            $file = $request->file('document_1');
            if (!isset($file)) {
                throw new \Exception('No se subio un archivo');
            }

            $fileName = $request->id . '_' . $file->getClientOriginalName();
            $destinationPath = storage_path($request->id);
            $file->move($destinationPath, $fileName);
            $file = new CURLFILE($destinationPath . '/' . $fileName);

            $data = ['contact-id' => $user->contact_id,
                'file' => $file,
                'label' => $request->document_type,
                'public' => 'false'
            ];

            $response = Utils::curl(('/v2/uploaded-documents'), 'POST', $data, []);


            if (!isset($response['data'])) {
                if (isset($response['errors']))
                    throw new \Exception($response['errors'][0]['detail']);
                else {
                    throw new \Exception($response['message']);
                }
            }


            if ($request->file_to == 'contacto') {
                $file = $request->file('document_2');

                if (isset($file)) {
                    $fileName = $request->id . '_' . $file->getClientOriginalName();
                    $destinationPath = storage_path($request->id);
                    $file->move($destinationPath, $fileName);
                    $file = new CURLFILE($destinationPath . '/' . $fileName);

                    $data = ['contact-id' => $user->contact_id,
                        'file' => $file,
                        'label' => $request->document_type,
                        'public' => 'false'
                    ];

                    $response2 = Utils::curl(('/v2/uploaded-documents'), 'POST', $data, []);


                    if (!isset($response2['data'])) {
                        if (isset($response2['errors']))
                            throw new \Exception($response2['errors'][0]['detail']);
                        else {
                            throw new \Exception($response2['message']);
                        }
                    }
                }

                //Creación del document check del mismo
                $check['contact-id'] = $user->contact_id;
                $check["uploaded-document-id"] = $response['data']['id'];
                if ($request->document_type == 'other')
                    $check['kyc-document-other-type'] = $request->other_type;

                if (isset($response2))
                    $check["backside-document-id"] = $response2['data']['id'];

                $check['kyc-document-type'] = $request->document_type;
                if (isset($request->identity_photo)) {
                    $check['identity'] = true;
                    $check['identity-photo'] = true;
                } else {
                    $check['identity'] = false;
                    $check['identity-photo'] = false;
                }

                if (isset($request->proof_of_address)) {
                    $check["proof-of-address"] = true;
                } else {
                    $check["proof-of-address"] = false;
                }

                $check['kyc-document-country'] = $request->file_country;
                $check["expires-on"] = $request->expires_on;

                $body['type'] = "kyc-document-checks";
                $body['attributes'] = $check;

                $header['Content-Type'] = 'application/json';

                $data['data'] = $body;

                $kyc_check = Utils::curl('/v2/kyc-document-checks', 'POST', json_encode($data), $header);

                if (!isset($kyc_check['data'])) {
                    if (isset($kyc_check['errors']))
                        throw new \Exception($kyc_check['errors'][0]['detail']);
                    else {
                        throw new \Exception($kyc_check['message']);
                    }
                }

                $archivo1 = new prime_trust_file_contacts();
                $archivo1->contact_id = $user->id;
                $archivo1->file_name = $fileName;
                $archivo1->file_route = $destinationPath . '/' . $fileName;
                $archivo1->file_id = $response['data']['id'];
                $archivo1->file_check = $kyc_check['data']['attributes']['status'];
                $archivo1->file_type = $request->document_type;
                $archivo1->file_expires_date = $request->expires_on;
                $archivo1->file_country = $request->file_country;
                $archivo1->kyc_check_id = $kyc_check['data']['id'];
                $archivo1->backside = 0;
                $archivo1->save();

                if (isset($response2)) {
                    $archivo2 = new prime_trust_file_contacts();
                    $archivo2->contact_id = isset($contactCompany) ? $contactCompany->id : $user->id;
                    $archivo2->file_name = $fileName;
                    $archivo2->file_route = $destinationPath . '/' . $fileName;
                    $archivo2->file_id = $response['data']['id'];
                    $archivo2->file_check = $kyc_check['data']['attributes']['status'];
                    $archivo2->file_type = $request->document_type;
                    $archivo2->file_expires_date = $request->expires_on;
                    $archivo2->file_country = $request->file_country;
                    $archivo2->kyc_check_id = $kyc_check['data']['id'];
                    $archivo2->backside = 1;
                    $archivo2->save();
                }

                $this->crear_auditoria(0, 'Subida de documento del usuario: ' . $user->name, 'NA');


                return response()->json(['ok' => true]);
            }

            $archivo1 = new prime_trust_file_contacts();
            $archivo1->contact_id = $user->id;
            $archivo1->file_name = $fileName;
            $archivo1->file_route = $destinationPath . '/' . $fileName;
            $archivo1->file_id = $response['data']['id'];
            $archivo1->file_check = 'pending';
            $archivo1->file_type = $request->document_type;
            $archivo1->file_expires_date = $request->expires_on;
            $archivo1->file_country = $request->file_country;
            $archivo1->kyc_check_id = 'manual_review';
            $archivo1->backside = 0;
            $archivo1->save();

            $this->crear_auditoria(0, 'Subida de documento del usuario: ' . $user->name, 'NA');


            return response()->json(['ok' => true]);

        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }
    }

    public function check_documento($id)
    {
        $title = 'Revision de documentos de usuarios Prime Trust (KYC)';

        $prime = prime_trust_contacts::select('contact_type')->find($id);

        return view('mods.PrimeTrust.contactos.check_document', compact('title', 'id','prime'));

    }

    public function documentRecords($id)
    {
        try {
            $user = prime_trust_contacts::find($id);

            //Backside significa que es solo el front
            $model = prime_trust_file_contacts::with('contact')->where('backside', '=', 0);
            if ($user->contact_type == 'company'){

                $contactos_relacionados = prime_trust_contacts::select('id')->where('account_id',$user->account_id)->where('subContact',1)->get();

                $ids =[$user->id];
                foreach ($contactos_relacionados as $related){
                    array_push($ids,$related->id);
                }
                $model = $model->whereIn('contact_id', $ids)->get();
            }else{
                $model = $model->where('contact_id',$user->id);
            }

            return Datatables::of($model)->make();

        } catch (\Exception $e) {

            return response()->json(['ok' => false, 'message' => $e->getMessage()]);

        }
    }

    public function contact_exceptions($id)
    {
        $title = 'Errores generados en la validación de la información del cliente';

        $contact_id = prime_trust_contacts::select('contact_id')->find($id);

        $contact_id = $contact_id->contact_id;

        return view('mods.PrimeTrust.contactos.exceptions.exceptions', compact('title', 'contact_id'));

    }

    public function contact_exceptions_records($id)
    {

        try {
            $userPrime = prime_trust_contacts::select('contact_id', 'account_id', 'contact_type')->where('contact_id', $id)->first();

            $ids = [$userPrime->contact_id];
            if ($userPrime->contact_type == 'company') {
                $sub = prime_trust_contacts::select('contact_id')->where('account_id', $userPrime->account_id)->where('subContact', 1)->first();
                array_push($ids, $sub->contact_id);
            }

            $model = prime_trust_contact_kyc_exception::whereIn('contact_id', $ids)->get();
            return Datatables::of($model)->make();

        } catch (\Exception $e) {

            return response()->json(['ok' => false, 'message' => $e->getMessage()]);

        }

    }

    public function cipExceptions($id)
    {
        $title = 'CIP Excepciones';
        $contact_id = prime_trust_contacts::select('contact_id')->find($id);

        $contact_id = $contact_id->contact_id;

        return view('mods.PrimeTrust.contactos.exceptions.cip_exceptions', compact('title', 'contact_id'));

    }

    public function cip_exceptions_records($id)
    {

        try {
            $model = prime_trust_contact_exception::where('contact_id', $id)->get();

            return Datatables::of($model)->make();

        } catch (\Exception $e) {

            return response()->json(['ok' => false, 'message' => $e->getMessage()]);

        }

    }

    public function modalBalance($id)
    {
        try {
            $contact = prime_trust_contacts::find($id);

            if (!isset($contact)) {
                throw new \Exception('No se encontro el usuario especificado');
            }

            $saldo = $this->disbursableCash($contact);

            $account = $contact->account_number;

            if (isset($saldo['ok']) && $saldo['ok'] == false) {
                throw new \Exception('Error en la consulta de saldo');
            }

            $title = 'Saldos de ' . $contact->name;

            return view('mods.PrimeTrust.contactos.saldo.saldos', compact('saldo', 'title','account'));

        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }
    }

    public function modalEstadoCuenta(){
        $title = 'Consultar Estado de Cuenta';
        return view('mods.PrimeTrust.contactos.estadoCuenta.estadoCuenta',compact('title'));
    }

    public function consultarEstadoCuenta(Request $request){
        try{

            if (!isset($request->fecha) || !isset($request->contacto_resultado))
                throw new \Exception('No se especificó la información solicitada');

            $fecha = Carbon::createFromFormat("m-Y", $request->fecha);

            $contact = prime_trust_contacts::select('account_id')->find($request->contacto_resultado);

            if (!isset($contact))
                throw new \Exception('No se encontró el usuario solicitado');

            $header['Content-Type'] = 'application/json';

            $response = Utils::curl('/v2/accounts/'. $contact->account_id .'/account-statements?filter[year]='. $fecha->year .'&filter[month]='. $fecha->month .'&filter[format]=pdf', 'GET', null, $header);

            //Validación de errores, el primero es error de prime y el segundo error de CURL o de codigo
            if (!isset($response['data'])) {
                if (isset($response['errors']))
                    throw new \Exception($response['errors'][0]['detail']);
                else {
                    throw new \Exception($response['message']);
                }
            }

            return response()->json(['ok' => true, 'url' => $response['data']['attributes']['url']]);
        }catch (\Exception $e){

            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre.' '. $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();

            return response()->json(['ok' => false, 'message' => 'Error en el generado del estado de cuenta']);
        }
    }

    public function relatedContactsView($id){

        try{

            $title=' Contactos relacionados de: ';
            $contacto = prime_trust_contacts::select('name', 'status')->find($id);
            $recordsRoute = route('Prime_trust.ver_contactos.records',['id'=>$id]);
            $mainContact = $id;

            return view('mods.PrimeTrust.contactos.company.contactos', compact('title', 'contacto','recordsRoute','mainContact'));

        }catch(\Exception $e){
        }
    }

    public function relatedContactsRecords($id){
        try{
            $contacto = prime_trust_contacts::find($id);
            $model = prime_trust_contacts::select('id', 'alias', 'label','name','contact_type','percentage','email', 'status', 'subCompany_id')->where('account_id', $contacto->account_id)
                ->where('subContact', 1);

            return Datatables::of($model)->make();
        }catch (\Exception $e){
            return response()->json(['ok'=>false]);
        }
    }

    public function createRelatedView($id){
        try{
            if (!isset($id))
                throw new \Exception('No se especificó el usuario especificado');

            $userPrime = prime_trust_contacts::find($id);
            $regionsUs = Utils::regionesUS();
            $contactosEmpresa = prime_trust_contacts::where('account_id',$userPrime->account_id)
                ->where('contact_type', 'company')
                ->get();

            if (!isset($userPrime))
                throw new \Exception('Contacto no encontrado');

            if ($userPrime->contact_type != 'company')
                throw new \Exception('El contacto seleccionado no es una empresa');

            $title = 'Creación de usuario relacionado';

            $countries = Utils::paisesAutorizadosContactos();

            $route = route('Prime_trust.createRelated.store',['id'=>$id]);

            if ($userPrime->subContact){

                $main = prime_trust_contacts::select('id')->where('account_id',$userPrime->account_id)->where('subContact',0)->first();
            }

            $redirect = route('Prime_trust.ver_contactos',['id'=>(isset($main) ? $main->id: $userPrime->id)]);
            $oper = 'create';
            $subcontacto = $userPrime->subContact;

            return view('mods.PrimeTrust.contactos.contactoRelacionado.form',compact('title','countries','route','subcontacto','redirect','oper','regionsUs','contactosEmpresa', 'userPrime'));

        }catch (\Exception $e){
            $message = $e->getMessage();
            return view('mods.PrimeTrust.errorModal',compact('message'));
        }
    }

    public function relatedType($type, $id= null){

        $vista = $type == 'company' ? 'components.form.prime_trust.companyContact' : 'components.form.prime_trust.naturalContact';
        $countries = Utils::paisesAutorizadosContactos();
        $regionsUs = Utils::regionesUS();


        if($id != null){
            $userPrime = prime_trust_contacts::find($id);
            $contactosEmpresa = prime_trust_contacts::where('account_id',$userPrime->account_id)
                ->where('contact_type', 'company')
                ->get();
        }else{
            $contactosEmpresa = null;
        }

        if($type == 'company'){
            $oper = 'crear';
        }else{
            $oper = 'create';
        }

        return view($vista,compact('countries','regionsUs', 'oper', 'contactosEmpresa'));

    }

    public function createRelatedStore(Request $request,$id){
        try{


            $primeUser = prime_trust_contacts::find($id);

            if (!isset($primeUser))
                throw new \Exception('No se encontro el usuario principal');

            if($request->contact_type== 'natural_person'){
                $date_birth = Carbon::createFromFormat('d-m-Y', $request->date_birth)->format('Y-m-d');

                $usuario = new prime_trust_contacts();
                $usuario->name = $request->name;
                if($request->contactoEmpresa == $primeUser->id){
                    $usuario->alias = $request->name. ' Related Contact of '.$primeUser->name ;
                }else{
                    $cr =prime_trust_contacts::find($request->contactoEmpresa);
                    $usuario->alias = $request->name. ' Related Contact of '.$cr->name ;
                    $cr->save();
                }
                $usuario->account_id = $primeUser->account_id;
                $usuario->account_number = '';
                $usuario->contact_id = '';
                $usuario->contact_type = 'natural_person';
                $usuario->email = $request->email;
                $usuario->sex =  $request->sex;
                $usuario->date_birth = $date_birth;
                $usuario->tax_number = $request->tax_id;
                $usuario->tax_country = $request->tax_country;
                if (isset( $request->tax_state) && ($request->tax_state == 'US')) {
                    $usuario->tax_state = $request->tax_state;
                }
                $usuario->country_phone_number = $request->phone_country;
                $usuario->phone_number = $request->phone_number;
                $usuario->label = $request->label;
                if (isset($request->sms_text)) {
                    $usuario->sms_phone_number = 1;
                } else {
                    $usuario->sms_phone_number = 0;
                }

                $usuario->address_street_1 = $request->street1;
                if (isset($request->street2))
                    $usuario->address_street_2 = $request->street2;

                $usuario->address_postal_code = $request->postal_code;
                $usuario->address_city = $request->city;
                $usuario->address_region = $request->region;
                $usuario->address_country = $request->country;
                $usuario->status = 2;
                $usuario->aml_cleared = 0;
                $usuario->cip_cleared = 0;
                $usuario->created_at = Carbon::now();
                $usuario->subContact = 1;

                if($request->contactoEmpresa == $primeUser->id){
                    $usuario->subCompany_id = null;
                }else{
                    $cr =prime_trust_contacts::find($request->contactoEmpresa);
                    $usuario->subCompany_id = $cr->id;
                }
                $usuario->percentage = $request->percentage;
                $usuario->save();




            }else{

                //SUB EMPRESA

                $date_birth = Carbon::createFromFormat('d-m-Y', $request->date_birth)->format('Y-m-d');

                $usuario = new prime_trust_contacts();

                if($request->contactoEmpresa != $primeUser->id && $request->contactoEmpresa != null ){
                    $usuario->subCompany_id = $request->contactoEmpresa;
                    $usuario->second_order = 1;
                }

                $usuario->name = $request->name;

                if($request->contactoEmpresa != $primeUser->id && $request->contactoEmpresa != null ){
                    $user2prime = prime_trust_contacts::find($request->contactoEmpresa);
                    $usuario->alias = $request->name. ' Related Contact of '.$user2prime->name ;

                }else{
                    $usuario->alias = $request->name. ' Related Contact of '.$primeUser->name ;
                }


                $usuario->account_id = $primeUser->account_id;
                $usuario->label = $request->label;
                $usuario->authorized_signature = $request->authorized_signature;
                $usuario->account_number = $primeUser->account_number;
                $usuario->contact_id = $primeUser->contact_id;
                $usuario->date_birth = $date_birth;
                $usuario->contact_type = "company";
                $usuario->email =  $request->email;
                $usuario->country_phone_number = $request->phone_country;
                $usuario->tax_number =$request->tax_id;
                $usuario->tax_country = $request->tax_country;
                $usuario->phone_number = $request->phone_number;
                $usuario->region_formation = $request->region_formation;

                if (isset( $request->tax_state) && ($request->tax_country == 'US')) {
                    $usuario->tax_state = $request->tax_state;
                }

                if ($request->sms) {
                    $usuario->sms_phone_number = 1;
                } else {
                    $usuario->sms_phone_number = 0;
                }

                $usuario->address_street_1 = $request->street1;
                if (isset($request->street2))
                    $usuario->address_street_2 = $request->street2;

                $usuario->address_city = $request->city;
                $usuario->address_region = $request->region;
                $usuario->address_postal_code = $request->postal_code;
                $usuario->address_country = $request->country;
                $usuario->status = 2;
                $usuario->aml_cleared = 0;
                $usuario->cip_cleared = 0;
                $usuario->created_at = Carbon::now();
                $usuario->subContact = 1;
                $usuario->percentage = $request->percentage;

                $usuario->save();

                //CONTACTO RELACIONADO DE LA SUB EMPRESA
                $relatedContact = new prime_trust_contacts();
               $relatedContact->name = $request->nameRelated;
               $relatedContact->alias = $usuario->name . 's Account Related Contact';
               $relatedContact->account_id = $primeUser->account_id;
               $relatedContact->label = $request->labelRelated;
               $relatedContact->sex =  $request->sexRelated;
               $relatedContact->date_birth = $request->date_birthRelated;
               $relatedContact->email =  $request->emailRelated;
               $relatedContact->account_number = $primeUser->account_number;
               $relatedContact->contact_id = $primeUser->contact_id;
               $relatedContact->contact_type = "natural_person";
               $relatedContact->country_phone_number = $request->phone_countryRelated;
               $relatedContact->tax_number =$request->tax_idRelated;
               $relatedContact->tax_country = $request->tax_countryRelated;
               $relatedContact->phone_number = $request->phone_numberRelated;

                if (isset( $request->tax_stateRelated) && ($request->tax_countryRelated == 'US')) {
                    $relatedContact->tax_state = $request->tax_stateRelated;
                }

                if ($request->sms_textRelated) {
                    $relatedContact->sms_phone_number = 1;
                } else {
                    $relatedContact->sms_phone_number = 0;
                }

                $relatedContact->address_street_1 = $request->street1Related;
                if (isset($request->street2Related))
                    $relatedContact->address_street_2 = $request->street2Related;

                $relatedContact->address_postal_code = $request->postal_codeRelated;
                $relatedContact->address_city = $request->cityRelated;
                    if( $request->regionRelated !=null){
                        $relatedContact->address_region = $request->regionRelated;
                    }else{
                        $relatedContact->address_region = $request->regionRelated_select;
                    }
                $relatedContact->address_country = $request->countryRelated;
                $relatedContact->status = 2;
                $relatedContact->aml_cleared = 0;
                $relatedContact->cip_cleared = 0;
                $relatedContact->created_at = Carbon::now();
                $relatedContact->subContact = 1;
                $relatedContact->subCompany_id = $usuario->id;
                $relatedContact->percentage = $request->percentageRelated;
                $relatedContact->save();


            }


            $this->crear_auditoria(0, 'Creacion del contacto relacionado: ' . $usuario->name . ' ,para: ' . $primeUser->name, 'NA');

            return response()->json(['ok' => true]);
        }catch (\Exception $e){
            return response()->json(['ok' => false, 'ln'=>$e->getLine(),'message' => $e->getMessage()]);
        }
    }

    public function editRelatedView($id){
        try{
            if (!isset($id))
                throw new \Exception('No se especificó el usuario especificado');

            $contact = prime_trust_contacts::find($id);

            if (!isset($contact))
                throw new \Exception('Contacto no encontrado');

            $title = 'Edición de Contacto relacionado';

            $countries = Utils::paisesAutorizadosContactos();
            $regionsUs = Utils::regionesUS();
            $route = route('Prime_trust.editRelated.store',['id'=>$id]);

            if ($contact->subContact){
                $main = prime_trust_contacts::select('id')->where('account_id',$contact->account_id)->where('subContact',0)->first();
            }

            $redirect = route('Prime_trust.ver_contactos',['id'=>(isset($main) ? $main->id: $contact->id)]);

            $oper = 'edit';

            if ($contact->subContact && $contact->contact_type == 'company'){
                $contactRelated = prime_trust_contacts::where('subContact',1)->where('subCompany_id',$contact->id)->first();

                if(isset($related)){
                    return view('mods.PrimeTrust.contactos.contactoRelacionado.form',compact('title','countries','route','redirect','contact','contactRelated','oper','regionsUs'));
                }
            }

            return view('mods.PrimeTrust.contactos.contactoRelacionado.form',compact('title','countries','route','redirect','contact','oper','regionsUs'));

        }catch (\Exception $e){
            $message = $e->getMessage();
            return view('mods.PrimeTrust.errorModal',compact('message'));
        }
    }

    public function editRelatedStore(Request $request, $id){
        try {
            $contact = prime_trust_contacts::find($id);

            if($contact->status == 5)
                throw new \Exception('El usuario ya fue confirmado por Prime Trust');

            $datebirth = Carbon::createFromFormat('d-m-Y',$request->date_birth)->format('Y-m-d');

            if($contact->status == 1){


                if($request->contact_type == 'natural_person'){

                    if($contact->subContact_id == null){
                        $body['type'] = "contacts";

                        $attributes = [];

                        $date_birth = Carbon::createFromFormat("d-m-Y", $request->date_birth);

                        $attributes['name'] = $request->name;
                        $attributes['authorized-signature'] = $request->name;
                        $attributes['email'] = $request->email;
                        if (isset($request->label))
                            $attributes['label'] = $request->label;
                        $attributes['date-of-birth'] = $datebirth;
                        $attributes['tax-id-number'] = $request->tax_id;
                        $attributes['tax-country'] = $request->tax_country;
                        if (isset($request->tax_state) && ($request->tax_country == 'US')) {
                            $attributes['tax-state'] = strtoupper($request->tax_state);
                        }
                        $attributes['sex'] = $request->sex;

                        $phone_number['country'] = $request->phone_country;
                        $phone_number['number'] = $request->phone_number;
                        if ($request->sms_text)
                            $phone_number['sms'] = true;

                        $primary_address['street-1'] = $request->street1;

                        if (isset($request->street2))
                            $primary_address['street-2'] = $request->street2;

                        $primary_address['postal-code'] = $request->postal_code;
                        $primary_address['city'] = $request->city;
                        $primary_address['region'] = $request->region;
                        $primary_address['country'] = $request->country;

                        $attributes['primary-phone-number'] = $phone_number;
                        $attributes['primary-address'] = $primary_address;

                        $body['attributes'] = $attributes;

                        $data['data'] = $body;

                        $header['Content-Type'] = 'application/json';

                        $response = Utils::curl('/v2/contacts/' . $contact->contact_id, 'PATCH', json_encode($data), $header);

                        //Validación de errores, el primero es error de prime y el segundo error de CURL o de codigo
                        if (!isset($response['data'])) {
                            if (isset($response['errors']))
                                throw new \Exception($response['errors'][0]['detail']);
                            else {
                                throw new \Exception($response['message']);
                            }
                        }

                        $contact->name = $request->name;
                        $contact->email = $request->email;
                        $contact->sex =  $request->sex;
                        $contact->tax_number = $request->tax_id;
                        $contact->tax_country = $request->tax_country;
                        $contact->date_birth = $datebirth;
                        if (isset( $request->tax_state) && ($request->tax_country == 'US')) {
                            $contact->tax_state = $request->tax_state;
                        }
                        $contact->country_phone_number = $request->phone_country;
                        $contact->phone_number = $request->phone_number;
                        $contact->label = $request->label;
                        if (isset($request->sms_text)) {
                            $contact->sms_phone_number = 1;
                        } else {
                            $contact->sms_phone_number = 0;
                        }

                        $contact->address_street_1 = $request->street1;
                        if (isset($request->street2))
                            $contact->address_street_2 = $request->street2;

                        $contact->address_postal_code = $request->postal_code;
                        $contact->address_city = $request->city;
                        $contact->address_region = $request->region;
                        $contact->address_country = $request->country;
                        $contact->percentage = $request->percentage;

                        $contact->save();


                        $primeUser = prime_trust_contacts::where('account_id',$contact->account_id)->where('subContact',0)->first();

                        if (!isset($primeUser))
                            throw new \Exception('Error en la modificiación de la relación con la cuenta principal');

                        //Si el usuario no tiene una relación ya establecida, se crea
                        if (!isset($usuario->relationship_id)) {
                            //Creación de la relación
                            $attributes = [];
                            $attributes['label'] = $contact->label;
                            if (isset($request->percentage) && $request->percentage != '')
                                $attributes['percent-ownership'] = $request->percentage == 0 ? null : $request->percentage;
                            $attributes['from-contact-id'] = $primeUser->contact_id;
                            $attributes['to-contact-id'] = $contact->contact_id;

                            $body = [];
                            $body['type'] = "contact-relationships";
                            $body['attributes'] = $attributes;

                            $data = [];
                            $data['data'] = $body;

                            $header['Content-Type'] = 'application/json';
                            $response = Utils::curl('/v2/contact-relationships', 'POST', json_encode($data), $header);

                            //Validación de errores, el primero es error de prime y el segundo error de CURL o de codigo
                            if (!isset($response['data'])) {
                                if (isset($response['errors'])){
//                                    throw new \Exception($response['errors'][0]['detail']);
                                }
                                else {
//                                    throw new \Exception($response['message']);
                                }
                            }else{

                                $contact->relationship_id = $response['data']['id'];
                            }



                        }else{
                            //Si el usuario ya tiene una relación establecida, se aplica un patch
                            $attributes = [];
                            $attributes['label'] = $request->label;
                            if (isset($request->percentage) && $request->percentage != '')
                                $attributes['percent-ownership'] = $request->percentage == 0 ? null : $request->percentage;

                            $body = [];
                            $body['type'] = "contact-relationships";
                            $body['attributes'] = $attributes;

                            $data = [];
                            $data['data'] = $body;

                            $header['Content-Type'] = 'application/json';
                            $response = Utils::curl('/v2/contact-relationships/'.$contact->relationship_id, 'PATCH', json_encode($data), $header);

                            //Validación de errores, el primero es error de prime y el segundo error de CURL o de codigo
                            if (!isset($response['data'])) {
                                if (isset($response['errors'])){
//                                    throw new \Exception($response['errors'][0]['detail']);
                                }
                                else {
//                                    throw new \Exception($response['message']);
                                }
                            }
                        }


                        $this->crear_auditoria(0, 'Edicion Del usuario Natural: ' . $contact->name, 'NA');

                        return response()->json(['ok' => true]);



                    }else{
                        //SELECCIONANDO LA COMPAÑIA
                        $company_relates = prime_trust_contacts::where('id',$contact->subContact_id)->first();
                        $attributes = [];
                        $related_data = [];
                        $owner = [];
                        $related_contact = [];

                        //Información de la SUB - empresa
                        $body['type'] = "contact";
                        $owner['contact-type'] = 'company';
                        $owner['account-id'] =  $company_relates->account_id;
                        $owner['account-roles'] = ["owner"];
                        $owner['name'] = $company_relates->name;
                        $owner['email'] = $company_relates->email;
                        $owner['tax-id-number'] = $company_relates->tax_number;
                        $owner['tax-country'] = $company_relates->tax_country;
                        if (isset($r->tax_state)) {
                            $owner['tax-state'] = strtoupper($company_relates->tax_state);
                        }
                        $owner['region-of-formation'] = $company_relates->region_formation;

                        $phone_number['number'] = $company_relates->phone_number;
                        if (isset($company_relates->sms_phone_number))
                            $phone_number['sms'] = true;
                        else {
                            $phone_number['sms'] = false;
                        }

                        $primary_address['street-1'] = $company_relates->address_street_1;

                        if (isset($request->address_street_2))
                            $primary_address['street-2'] = $company_relates->address_street_2;

                        $primary_address['postal-code'] = $company_relates->address_postal_code;
                        $primary_address['city'] = $company_relates->address_city;
                        $primary_address['region'] = $company_relates->address_region;
                        $primary_address['country'] = $company_relates->address_country;

                        $owner['primary-phone-number'] = $phone_number;
                        $owner['primary-address'] = $primary_address;


                        //CONTACTO RELACIONADO DE LA SUB EMPRESA
                        $related_contact['contact-type'] = 'natural_person';
                        $related_contact['name'] = $contact->name;
                        $related_contact['email'] = $contact->email;
                        $related_contact['tax-id-number'] = $contact->tax_number;
                        $related_contact['tax-country'] = $contact->tax_country;
                        $related_contact['account-roles'] = ["owner"];
                        if (isset($contact->tax_state)) {
                            $related_contact['tax_state_contacto'] = strtoupper($contact->tax_state);
                        }
                        $related_contact['date-of-birth'] = $contact->date_birth;

                        $related_contact['sex'] = $contact->sex;
                        $related_contact['label'] = $contact->label;

                        $related_contact_phone['country'] = $contact->country_phone_number;
                        $related_contact_phone['number'] = $contact->phone_number;
                        if (isset($contact->sms_phone_number))
                            $related_contact_phone['sms'] = true;
                        else {
                            $related_contact_phone['sms'] = false;
                        }

                        $related_contact_address['street-1'] = $contact->address_street_1;
                        if (isset($sub_related->address_street_2))
                            $related_contact_address['street-2'] = $contact->address_street_2;
                        $related_contact_address['postal-code'] = $contact->address_postal_code;
                        $related_contact_address['city'] = $contact->address_city;
                        $related_contact_address['region'] = $contact->address_region;
                        $related_contact_address['country'] = $contact->address_country;
                        $related_contact['percent-ownership'] = $contact->percentage;



                        $related_contact['primary-phone-number'] = $related_contact_phone;
                        $related_contact['primary-address'] = $related_contact_address;
                        array_push($related_data,$related_contact);

                        $owner['related-contacts'] = $related_data;
                        $body['attributes'] = $owner;
                        $data['data'] = $body;

                        $header['Content-Type'] = 'application/json';

                        $response = Utils::curl('/v2/contacts/'.$company_relates->contact_id, 'PATCH', json_encode($data), $header);

                        //Validación de errores, el primero es error de prime y el segundo error de CURL o de codigo
                        if (!isset($response['data'])) {
                            if (isset($response['errors'])){

                                throw new \Exception($response['errors'][0]['detail']);
                            }else {
                                throw new \Exception($response['message']);
                            }
                        }

                        $contact->name = $request->name;
                        $contact->email = $request->email;
                        $contact->sex =  $request->sex;
                        $contact->tax_number = $request->tax_id;
                        $contact->tax_country = $request->tax_country;
                        $contact->date_birth = $datebirth;
                        if (isset( $request->tax_state) && ($request->tax_country == 'US')) {
                            $contact->tax_state = $request->tax_state;
                        }
                        $contact->country_phone_number = $request->phone_country;
                        $contact->phone_number = $request->phone_number;
                        $contact->label = $request->label;
                        if (isset($request->sms_text)) {
                            $contact->sms_phone_number = 1;
                        } else {
                            $contact->sms_phone_number = 0;
                        }

                        $contact->address_street_1 = $request->street1;
                        if (isset($request->street2))
                            $contact->address_street_2 = $request->street2;

                        $contact->address_postal_code = $request->postal_code;
                        $contact->address_city = $request->city;
                        $contact->address_region = $request->region;
                        $contact->address_country = $request->country;
                        $contact->percentage = $request->percentage;

                        $contact->save();

                        if(!isset($contact->relationship_id)){

                            //RELATIONSHIP de SUB EMPRESA
                            $body=[];
                            $body['type'] = "contact-relationships";
                            $owner['from-contact-id'] = $company_relates->contact_id;
                            $owner['to-contact-id'] =  $contact->contact_id;
                            $owner['percent-ownership'] =  $contact->percentage;
                            $owner['label'] = $company_relates->label;

                            $body['attributes'] = $owner;

                            $data['data'] = $body;


                            $header['Content-Type'] = 'application/json';

                            $response = Utils::curl('/v2/contact-relationships', 'POST', json_encode($data), $header);

                            if (!isset($response['data'])) {
                                if (isset($response['errors'])){
//                            throw new \Exception($response['errors'][0]['detail']);
                                }else {
//                            throw new \Exception($response['message']);
                                }

                            }else{


                                $contact->relationship_id = $response['data']['id'];
                                $contact->save();
                            }
                        }

                        $this->crear_auditoria(0, 'Edicion Del usuario Natural: ' . $contact->name, 'NA');

                        return response()->json(['ok' => true]);
                    }



                }else{

                    $sub_related =prime_trust_contacts::where('subCompany_id',$contact->id)->first();

                    $userPrime =prime_trust_contacts::where('account_id', $contact->account_id)
                        ->where('subContact', 0)
                        ->first();



                    $attributes = [];
                    $related_data = [];
                    $owner = [];
                    $related_contact = [];

                    //Información de la SUB - empresa
                    $body['type'] = "contact";
                    $owner['contact-type'] = 'company';
                    $owner['account-id'] =  $contact->account_id;
                    $owner['account-roles'] = ["owner"];
                    $owner['name'] = $contact->name;
                    $owner['email'] = $contact->email;
                    $owner['tax-id-number'] = $contact->tax_number;
                    $owner['tax-country'] = $contact->tax_country;
                    if (isset($r->tax_state)) {
                        $owner['tax-state'] = strtoupper($contact->tax_state);
                    }
                    $owner['region-of-formation'] = $contact->region_formation;

                    $phone_number['number'] = $contact->phone_number;
                    if (isset($contact->sms_phone_number))
                        $phone_number['sms'] = true;
                    else {
                        $phone_number['sms'] = false;
                    }

                    $primary_address['street-1'] = $contact->address_street_1;

                    if (isset($request->address_street_2))
                        $primary_address['street-2'] = $contact->address_street_2;

                    $primary_address['postal-code'] = $contact->address_postal_code;
                    $primary_address['city'] = $contact->address_city;
                    $primary_address['region'] = $contact->address_region;
                    $primary_address['country'] = $contact->address_country;

                    $owner['primary-phone-number'] = $phone_number;
                    $owner['primary-address'] = $primary_address;


                    //CONTACTO RELACIONADO DE LA SUB EMPRESA
                    $related_contact['contact-type'] = 'natural_person';
                    $related_contact['name'] = $sub_related->name;
                    $related_contact['email'] = $sub_related->email;
                    $related_contact['tax-id-number'] = $sub_related->tax_number;
                    $related_contact['tax-country'] = $sub_related->tax_country;
                    $related_contact['account-roles'] = ["owner"];
                    if (isset($sub_related->tax_state)) {
                        $related_contact['tax_state_contacto'] = strtoupper($sub_related->tax_state);
                    }
                    $related_contact['date-of-birth'] = $sub_related->date_birth;

                    $related_contact['sex'] = $sub_related->sex;
                    $related_contact['label'] = $sub_related->label;

                    $related_contact_phone['country'] = $sub_related->country_phone_number;
                    $related_contact_phone['number'] = $sub_related->phone_number;
                    if (isset($sub_related->sms_phone_number))
                        $related_contact_phone['sms'] = true;
                    else {
                        $related_contact_phone['sms'] = false;
                    }

                    $related_contact_address['street-1'] = $sub_related->address_street_1;
                    if (isset($sub_related->address_street_2))
                        $related_contact_address['street-2'] = $sub_related->address_street_2;
                    $related_contact_address['postal-code'] = $sub_related->address_postal_code;
                    $related_contact_address['city'] = $sub_related->address_city;
                    $related_contact_address['region'] = $sub_related->address_region;
                    $related_contact_address['country'] = $sub_related->address_country;
                    $related_contact['percent-ownership'] = $sub_related->percentage;


                    $related_contact['primary-phone-number'] = $related_contact_phone;
                    $related_contact['primary-address'] = $related_contact_address;
                    array_push($related_data,$related_contact);

                    $owner['related-contacts'] = $related_data;
                    $body['attributes'] = $owner;
                    $data['data'] = $body;

                    $header['Content-Type'] = 'application/json';

                    $response = Utils::curl('/v2/contacts/' . $contact->contact_id, 'PATCH', json_encode($data), $header);


                    //Validación de errores, el primero es error de prime y el segundo error de CURL o de codigo
                    if (!isset($response['data'])) {
                        if (isset($response['errors'])){

                            throw new \Exception($response['errors'][0]['detail']);
                        }else {
                            throw new \Exception($response['message']);
                        }
                    }


                    if(!isset($contact->relationship_id )){
                        //RELATIONSHIP de SUB EMPRESA
                        $body=[];
                        $body['type'] = "contact-relationships";
                        $owner['from-contact-id'] = $userPrime->contact_id;
                        $owner['to-contact-id'] =  $contact->contact_id;
                        $owner['percent-ownership'] =  $sub_related->percentage;
                        $owner['label'] = $sub_related->label;

                        $body['attributes'] = $owner;

                        $data['data'] = $body;


                        $header['Content-Type'] = 'application/json';

                        $response = Utils::curl('/v2/contact-relationships', 'POST', json_encode($data), $header);

                        if (!isset($response['data'])) {
                            if (isset($response['errors'])){
//                            throw new \Exception($response['errors'][0]['detail']);
                            }else {
//                            throw new \Exception($response['message']);
                            }

                        }else{
                            $contact->relationship_id = $response['data']['id'];
                            $contact->save();
                        }

                    }




                    //EDICION DE SUB EMPRESA
                    $contact->name = $request->name;
                    $contact->label = $request->alias;
                    $contact->authorized_signature = $request->authorized_signature;
                    $contact->contact_type = "company";
                    $contact->email =  $request->email;
                    $contact->country_phone_number = $request->phone_country;
                    $contact->tax_number =$request->tax_id;
                    $contact->tax_country = $request->tax_country;
                    $contact->date_birth = $datebirth;
                    $contact->phone_number = $request->phone_number;
                    $contact->region_formation = $request->region_formation;

                    if (isset( $request->tax_state) && ($request->tax_state == 'US')) {
                        $contact->tax_state = $request->tax_state;
                    }

                    if ($request->sms) {
                        $contact->sms_phone_number = 1;
                    } else {
                        $contact->sms_phone_number = 0;
                    }

                    $contact->address_street_1 = $request->street1;
                    if (isset($request->street2))
                        $contact->address_street_2 = $request->street2;

                    $contact->address_city = $request->city;
                    $contact->address_region = $request->region;
                    $contact->address_postal_code = $request->postal_code;
                    $contact->address_country = $request->country;
                    $contact->percentage = $request->percentage;
                    $contact->save();

                    $this->crear_auditoria(0, 'Edicion Del usuario Juridico: ' . $contact->name, 'NA');

                    return response()->json(['ok' => true]);


                }



            }


            //EDICION DE CONTACTO SI ESTA E ESTATUS 3 NO SE HA ENVIADO A PRIME_TRUST
            if($contact->status == 2 || $contact->status == 3){
                if($request->contact_type== 'natural_person'){
                    $contact->name = $request->name;
                    $contact->email = $request->email;
                    $contact->sex =  $request->sex;
                    $contact->tax_number = $request->tax_id;
                    $contact->tax_country = $request->tax_country;
                    $contact->date_birth = $datebirth;
                    if (isset( $request->tax_state) && ($request->tax_country == 'US')) {
                        $contact->tax_state = $request->tax_state;
                    }
                    $contact->country_phone_number = $request->phone_country;
                    $contact->phone_number = $request->phone_number;
                    $contact->label = $request->label;
                    if (isset($request->sms_text)) {
                        $contact->sms_phone_number = 1;
                    } else {
                        $contact->sms_phone_number = 0;
                    }

                    $contact->address_street_1 = $request->street1;
                    if (isset($request->street2))
                        $contact->address_street_2 = $request->street2;

                    $contact->address_postal_code = $request->postal_code;
                    $contact->address_city = $request->city;
                    $contact->address_region = $request->region;
                    $contact->address_country = $request->country;
                    $contact->percentage = $request->percentage;

                    $contact->save();

                }else{
                    //EDICION DE SUB EMPRESA
                    $contact->name = $request->name;
                    $contact->label = $request->alias;
                    $contact->authorized_signature = $request->authorized_signature;
                    $contact->contact_type = "company";
                    $contact->email =  $request->email;
                    $contact->country_phone_number = $request->phone_country;
                    $contact->tax_number =$request->tax_id;
                    $contact->tax_country = $request->tax_country;
                    $contact->date_birth = $datebirth;
                    $contact->phone_number = $request->phone_number;
                    $contact->region_formation = $request->region_formation;

                    if (isset( $request->tax_state) && ($request->tax_country == 'US')) {
                        $contact->tax_state = $request->tax_state;
                    }

                    if ($request->sms) {
                        $contact->sms_phone_number = 1;
                    } else {
                        $contact->sms_phone_number = 0;
                    }

                    $contact->address_street_1 = $request->street1;
                    if (isset($request->street2))
                        $contact->address_street_2 = $request->street2;

                    $contact->address_city = $request->city;
                    $contact->address_region = $request->region;
                    $contact->address_postal_code = $request->postal_code;
                    $contact->address_country = $request->country;
                    $contact->percentage = $request->percentage;
                    $contact->save();

                    $this->crear_auditoria(0, 'Edicion Del usuario Natural: ' . $contact->name, 'NA');

                }
                return response()->json(['ok' => true]);
            }

            return response()->json(['ok' => true]);


        }catch (\Exception $e){

            return response()->json(['ok' => false, 'message' => $e->getMessage(), 'line'=> $e->getLine()]);
        }
    }

    public function enviar_prime_view($id){

        try{
            $contact = prime_trust_contacts::find($id);
            $title = 'Enviar a Solicitud a Prime trust';
            $route = route('Prime_trust.agrement_company');

            return view('mods.PrimeTrust.contactos.company.enviarPt', compact('contact', 'title', 'route'));

        }catch (\Exception $e){

            return response()->json(['ok' => false, 'message' => $e->getMessage(), 'line'=> $e->getLine()]);
        }

    }

    public function agrement_company(Request $request){
        try {
            $userPrime = prime_trust_contacts::find($request->id);

            if($userPrime->status == 5 || $userPrime->status == 1){

                throw new \Exception('Este contacto ya se envio a PrimeTrust');
            }


            $related =  prime_trust_contacts::where('label', 'Authorized Signature')
            ->first();


            $body['type'] = "account";

            $attributes = [];
            $attributes['account-type'] = 'custodial';
            $attributes['name'] = $userPrime->alias . 's Account';
            $attributes['authorized-signature'] = $userPrime->name;

            $owner['contact-type'] = 'company';
            $owner['name'] = $userPrime->name;
            $owner['email'] = $userPrime->email;
            $owner['tax-id-number'] = $userPrime->tax_number;
            $owner['tax-country'] = $userPrime->tax_country;
            if (isset($userPrime->tax_state)) {
                $owner['tax-state'] = $userPrime->tax_state;
            }
            $owner['date-of-incorporation'] = $userPrime->date_birth;
            $owner['region-of-formation'] = $userPrime->region_formation;
//            $owner['sex'] = $userPrime->sex ?? 'unspecified';

            $phone_number['country'] = $userPrime->country_phone_number;
            $phone_number['number'] = $userPrime->phone_number;
            if ($userPrime->sms_phone_number)
                $phone_number['sms'] = true;

            $primary_address['street-1'] = $userPrime->address_street_1;

            if (isset($userPrime->address_street_2)) {
                $primary_address['street-2'] = $userPrime->address_street_2;
            }

            $primary_address['postal-code'] = $userPrime->address_postal_code;
            $primary_address['city'] = $userPrime->address_city;
            $primary_address['region'] = $userPrime->address_region;
            $primary_address['country'] = $userPrime->address_country;

            $owner['primary-phone-number'] = $phone_number;
            $owner['primary-address'] = $primary_address;

            $attributes['owner'] = $owner;
            $body['attributes'] = $attributes;

            $data['data'] = $body;

            $header['Content-Type'] = 'application/json';
            $response = Utils::curl('/v2/agreement-previews', 'POST', json_encode($data), $header);

            //Validación de errores, el primero es error de prime y el segundo error de CURL o de codigo
            if (!isset($response['data'])) {
                if (isset($response['errors']))
                    throw new \Exception($response['errors'][0]['detail']);
                else {
                    throw new \Exception($response['message']);
                }
            }

            $response = Utils::curl('/v2/agreement-previews', 'POST', json_encode($data), $header);
            return response()->json(['ok' => true, 'contenido' => $response]);

        }catch (\Exception $e){

            return response()->json(['ok' => false, 'message' => $e->getMessage(), 'line'=> $e->getLine()]);
        }
    }

    public function enviar_prime(Request $request){
        try {

            $userPrime = prime_trust_contacts::find($request->id);

            if($userPrime->status == 5 || $userPrime->status == 1){

                throw new \Exception('Este contacto ya se envio a PrimeTrust');
            }

            $related = prime_trust_contacts::where('account_id', $userPrime->account_id)
                ->where('subContact', 1)
                ->where('subCompany_id', null)
                ->where('label', 'Authorized Signature')
                ->first();

                $relates = prime_trust_contacts::where('account_id', $userPrime->account_id)
                ->where('subContact', 1)
                ->where('subCompany_id', null)
                ->get();


            $company_relates = prime_trust_contacts::where('account_id', $userPrime->account_id)
                ->where('contact_type', 'company')
                ->where('subContact', 1)
                ->get();

            $body=[];

            $body['type'] = "account";

            $attributes = [];
            $attributes['account-type'] = 'custodial';
            $attributes['name'] = $userPrime->alias . "'s Account";
            $attributes['authorized-signature'] = $related->name;


            //Información de la empresa
            $owner['contact-type'] = 'company';
            $owner['name'] = $userPrime->name;
            $owner['email'] = $userPrime->email;
            $owner['tax-id-number'] = $userPrime->tax_number;
            $owner['tax-country'] = $userPrime->tax_country;
            if (isset($userPrime->tax_state)) {
                $owner['tax-state'] = strtoupper($userPrime->tax_state);
            }
            $owner['region-of-formation'] = $userPrime->region_formation;

            $phone_number['country'] = $userPrime->country_phone_number;
            $phone_number['number'] = $userPrime->phone_number;
            if (isset($userPrime->sms_phone_number))
                $phone_number['sms'] = true;
            else {
                $phone_number['sms'] = false;
            }

            $primary_address['street-1'] = $userPrime->address_street_1;

            if (isset($request->address_street_2))
                $primary_address['street-2'] = $userPrime->address_street_2;

            $primary_address['postal-code'] = $userPrime->address_postal_code;
            $primary_address['city'] = $userPrime->address_city;
            $primary_address['region'] = $userPrime->address_region;
            $primary_address['country'] = $userPrime->address_country;

            $owner['primary-phone-number'] = $phone_number;
            $owner['primary-address'] = $primary_address;

            //Contacto asociado

            $related_data=[];
            $related_contact=[];

            foreach ($relates as $r){
                $related_contact=[];
                if($r->contact_type == 'natural_person'){

                    $related_contact['contact-type'] = 'natural_person';
                    $related_contact['name'] = $r->name;
                    $related_contact['email'] = $r->email;
                    $related_contact['tax-id-number'] = $r->tax_number;
                    $related_contact['tax-country'] = $r->tax_country;
                    if ($r->tax_country == 'US') {
                        $related_contact['tax_state'] = strtoupper($r->tax_state);
                    }
                    $related_contact['date-of-birth'] = $r->date_birth;

                    $related_contact['sex'] = $r->sex;
                    $related_contact['label'] = $r->label;

                    $related_contact_phone['country'] = $r->country_phone_number;
                    $related_contact_phone['number'] = $r->phone_number;
                    if (isset($related->sms_phone_number))
                        $related_contact_phone['sms'] = true;
                    else {
                        $related_contact_phone['sms'] = false;
                    }

                    $related_contact_address['street-1'] = $r->address_street_1;
                    if (isset($r->address_street_2))
                        $related_contact_address['street-2'] = $r->address_street_2;
                    $related_contact_address['postal-code'] = $r->address_postal_code;
                    $related_contact_address['city'] = $r->address_city;
                    $related_contact_address['region'] = $r->address_region;
                    $related_contact_address['country'] = $r->address_country;
                    $related_contact['percent-ownership'] = $r->percentage;


                    $related_contact['primary-phone-number'] = $related_contact_phone;
                    $related_contact['primary-address'] = $related_contact_address;

                }
                if($r->contact_type == 'company'){
                    $sub_related = prime_trust_contacts::where('account_id', $r->account_id)
                        ->where('subContact', 1)
                        ->where('contact_type', 'natural_person')
                        ->where('subCompany_id', $r->id)
                        ->first();

                    if($sub_related == null){

                        $related_contact['contact-type'] = 'company';
                        $related_contact['name'] = $r->name;
                        $related_contact['label'] = $r->label;
                        $related_contact['email'] = $r->email;
                        $related_contact['tax-id-number'] = $r->tax_number;
                        $related_contact['tax-country'] = $r->tax_country;
                        $related_contact['region-of-formation'] = $r->region_formation;
                        if ($r->tax_country == 'US') {
                            $related_contact['tax_state'] = strtoupper($r->tax_state);
                        }
//                            $related_contact['date-of-incorporation'] = $r->date_birth;
//                            $related_contact['sex'] = 'unspecified';

                        $related_contact_phone['country'] = $r->country_phone_number;
                        $related_contact_phone['number'] = $r->phone_number;
                        if (isset($related->sms_phone_number))
                            $related_contact_phone['sms'] = true;
                        else {
                            $related_contact_phone['sms'] = false;
                        }

                        $related_contact_address['street-1'] = $r->address_street_1;
                        if (isset($r->address_street_2))
                            $related_contact_address['street-2'] = $r->address_street_2;
                        $related_contact_address['postal-code'] = $r->address_postal_code;
                        $related_contact_address['city'] = $r->address_city;
                        $related_contact_address['region'] = $r->address_region;
                        $related_contact_address['country'] = $r->address_country;
                        $related_contact['percent-ownership'] = $r->percentage;


                        $related_contact['primary-phone-number'] = $related_contact_phone;
                        $related_contact['primary-address'] = $related_contact_address;
                    }
                }

                if(count($related_contact) != 0){
                    array_push($related_data,$related_contact);
                }
            }


            $owner['related-contacts'] = $related_data;


            $attributes['owner'] = $owner;

            $body['attributes'] = $attributes;
            $data['data'] = $body;
            $header['Content-Type'] = 'application/json';

            $response = Utils::curl('/v2/accounts?include=contacts', 'POST', json_encode($data), $header);


            //Validación de errores, el primero es error de prime y el segundo error de CURL o de codigo
            if (!isset($response['data'])) {
                if (isset($response['errors'])){
                    throw new \Exception($response['errors'][0]['detail']);
                }
                else {
                    throw new \Exception($response['message']);
                }
            }

            $arrayId= [];

            for( $i = 1; $i < count($response['included']); $i++){
                $arrayId[$response['included'][$i]['attributes']['tax-id-number']]= [$response['included'][$i]['id']];
            }

            $userPrime->account_id = $response['data']['id'];
            $userPrime->account_number = $response['data']['attributes']['number'];
            $userPrime->contact_id = $response['included'][0]['id'];
            $userPrime->status = 1;
            $userPrime->save();

            foreach ($relates as $r){
                $r->account_id = $response['data']['id'];
                $r->save();
            }

            foreach ($arrayId as $id => $value){

                $contacto = prime_trust_contacts::where('account_id',$userPrime->account_id)->where('tax_number', $id)->first();
                $contacto->contact_id = $value[0];
                $contacto->save();

            }


            $header['Content-Type'] = 'application/json';
            $response2 = Utils::curl('/v2/contact-relationships?from-contact.id='.$userPrime->contact_id, 'GET', null, $header);

            $arrRela=[];

            for( $i = 0; $i < count($response2['data']); $i++){
                $id =str_ireplace('/v2/contacts/','',$response2['data'][$i]['relationships']['to-contact']['links']['related']);
                $arrRela[$id]= [$response2['data'][$i]['id']];
            }

            foreach ($arrRela as $id => $value){

                $contacto = prime_trust_contacts::where('contact_id',$id)->first();
                $contacto->relationship_id = $value[0];
                $contacto->account_number = $userPrime->account_number;
                $contacto->status = 1;
                $contacto->save();

            }


            $webhookCreation = $this->createWebhook($userPrime);
            if (!$webhookCreation['ok']) {
                $userPrime->status = 7;
                throw new \Exception('An error occurs during the creation of the contact');
            }



            //LLAMADA A CONTACTOS EMPRESARIALES

            $related_data=[];
            $body=[];
            $owner=[];
            $primary_address=[];
            if(isset($company_relates) || count($company_relates) != 0){

                foreach ($company_relates as $r ){



                    if($r->second_order == 0){

                        /*
                        * FLUJO DE RELACION DE SUB EMPRESA DENTRO DE LA EMPRESA PRINCIPAL
                         *
                        * */

                        $sub_related = prime_trust_contacts::where('account_id', $r->account_id)
                            ->where('subContact', 1)
                            ->where('contact_type', 'natural_person')
                            ->where('subCompany_id', $r->id)
                            ->first();

                        if($sub_related){

                            $attributes = [];
                            $related_data = [];
                            $related_contact = [];


                            //Información de la SUB - empresa
                            $body['type'] = "contact";
                            $owner['contact-type'] = 'company';
                            $owner['account-id'] =  $userPrime->account_id;
                            $owner['account-roles'] = ["owner"];
                            $owner['name'] = $r->name;
                            $owner['email'] = $r->email;
                            $owner['tax-id-number'] = $r->tax_number;
                            $owner['tax-country'] = $r->tax_country;
                            if (isset($r->tax_state)) {
                                $owner['tax-state'] = strtoupper($r->tax_state);
                            }
                            $owner['region-of-formation'] = $r->region_formation;

                            $phone_number['number'] = $r->phone_number;
                            if (isset($r->sms_phone_number))
                                $phone_number['sms'] = true;
                            else {
                                $phone_number['sms'] = false;
                            }

                            $primary_address['street-1'] = $r->address_street_1;

                            if (isset($request->address_street_2))
                                $primary_address['street-2'] = $r->address_street_2;

                            $primary_address['postal-code'] = $r->address_postal_code;
                            $primary_address['city'] = $r->address_city;
                            $primary_address['region'] = $r->address_region;
                            $primary_address['country'] = $r->address_country;

                            $owner['primary-phone-number'] = $phone_number;
                            $owner['primary-address'] = $primary_address;


                            //CONTACTO RELACIONADO DE LA SUB EMPRESA

                            $related_contact['contact-type'] = 'natural_person';
                            $related_contact['name'] = $sub_related->name;
                            $related_contact['email'] = $sub_related->email;
                            $related_contact['tax-id-number'] = $sub_related->tax_number;
                            $related_contact['tax-country'] = $sub_related->tax_country;
                            $related_contact['account-roles'] =["owner"];
                            if (isset($sub_related->tax_state)) {
                                $related_contact['tax_state'] = strtoupper($sub_related->tax_state);
                            }
                            $related_contact['date-of-birth'] = $sub_related->date_birth;

                            $related_contact['sex'] = $sub_related->sex;
                            $related_contact['label'] = $sub_related->label;

                            $related_contact_phone['country'] = $sub_related->country_phone_number;
                            $related_contact_phone['number'] = $sub_related->phone_number;
                            if (isset($sub_related->sms_phone_number))
                                $related_contact_phone['sms'] = true;
                            else {
                                $related_contact_phone['sms'] = false;
                            }

                            $related_contact_address['street-1'] = $sub_related->address_street_1;
                            if (isset($sub_related->address_street_2))
                                $related_contact_address['street-2'] = $sub_related->address_street_2;
                            $related_contact_address['postal-code'] = $sub_related->address_postal_code;
                            $related_contact_address['city'] = $sub_related->address_city;
                            $related_contact_address['region'] = $sub_related->address_region;
                            $related_contact_address['country'] = $sub_related->address_country;
                            $related_contact['percent-ownership'] = $sub_related->percentage;


                            $related_contact['primary-phone-number'] = $related_contact_phone;
                            $related_contact['primary-address'] = $related_contact_address;
                            array_push($related_data,$related_contact);


                            $owner['related-contacts'] = $related_data;
                            $body['attributes'] = $owner;
                            $data['data'] = $body;



                            $header['Content-Type'] = 'application/json';

                            $response = Utils::curl('/v2/contacts', 'POST', json_encode($data), $header);

                            //Validación de errores, el primero es error de prime y el segundo error de CURL o de codigo
                            if (!isset($response['data'])) {
                                if (isset($response['errors'])){
                            throw new \Exception($response['errors'][0]['detail']);
                                }else {
                            throw new \Exception($response['message']);
                                }

                                $r->account_id = $userPrime->account_id;
                                $r->account_number =  $userPrime->account_number;
                                $r->status = 3;
                                $r->save();

                                $sub_related->account_id = $userPrime->account_id;
                                $sub_related->account_number = $userPrime->account_number;
                                $sub_related->status = 3;
                                $sub_related->save();

                            }else{

                                $r->account_id = $userPrime->account_id;
                                $r->account_number =  $userPrime->account_number;
                                $r->contact_id = $response['data']['id'];
                                $r->status = 1;
                                $r->save();

                                $header['Content-Type'] = 'application/json';
                                $response2 = Utils::curl('/v2/contact-relationships?from-contact.id='.$r->contact_id, 'GET', null, $header);
                                $id =str_ireplace('/v2/contacts/','',$response2['data'][0]['relationships']['to-contact']['links']['related']);

                                $sub_related->account_id = $userPrime->account_id;
                                $sub_related->account_number = $userPrime->account_number;
                                $sub_related->contact_id = $id;
                                $sub_related->status = 1;
                                $sub_related->save();
                            }

//                        RELATIONSHIP de SUB EMPRESA
                            $body=[];
                            $owner=[];
                            $body['type'] = "contact-relationships";
                            $owner['from-contact-id'] = $userPrime->contact_id;
                            $owner['to-contact-id'] =  $r->contact_id;
                            $owner['percent-ownership'] =  $r->percentage;
                            $owner['label'] = $r->label;

                            $body['attributes'] = $owner;

                            $data['data'] = $body;

                            $header['Content-Type'] = 'application/json';

                            $response = Utils::curl('/v2/contact-relationships', 'POST', json_encode($data), $header);
//                        $response2 = Utils::curl('/v2/contact-relationships?from-contact.id='.$userPrime->contact_id, 'GET', null, $header);
                            if (!isset($response['data'])) {
                                if (isset($response['errors'])){
//                            throw new \Exception($response['errors'][0]['detail']);
                                }else {
//                            throw new \Exception($response['message']);
                                }

                            }else{
                                $r->relationship_id = $response['data']['id'];
                                $r->save();

//                     RELATIONSHIP de SUB CONTACTO POR SUB EMPRESA
                                $header['Content-Type'] = 'application/json';
                                $response2 = Utils::curl('/v2/contact-relationships?from-contact.id='.$r->contact_id, 'GET', null, $header);

                                $sub_related->relationship_id = $response2['data'][0]['id'];
                                $sub_related->save();

                            }

                        }


                    }else{

                        /*
                         * FLUJO DE RELACION DE SUB EMPRESA DENTRO DE UNA SUB EMPRESA
                         *
                         * */

                        $sub_related = prime_trust_contacts::where('account_id', $r->account_id)
                            ->where('subContact', 1)
                            ->where('subCompany_id', $r->id)
                            ->get();

//                        dd($sub_related);

                        $cr = prime_trust_contacts::find($r->subCompany_id);

                        if($sub_related){

                            $attributes = [];
                            $related_data = [];


                            //Información de la SUB - empresa
                            $body['type'] = "contact";
                            $owner['contact-type'] = 'company';
                            $owner['account-id'] =  $userPrime->account_id;
                            $owner['account-roles'] = ["owner"];
                            $owner['name'] = $r->name;
                            $owner['email'] = $r->email;
                            $owner['tax-id-number'] = $r->tax_number;
                            $owner['tax-country'] = $r->tax_country;
                            if (isset($r->tax_state)) {
                                $owner['tax-state'] = strtoupper($r->tax_state);
                            }
                            $owner['region-of-formation'] = $r->region_formation;

                            $phone_number['number'] = $r->phone_number;
                            if (isset($r->sms_phone_number))
                                $phone_number['sms'] = true;
                            else {
                                $phone_number['sms'] = false;
                            }

                            $primary_address['street-1'] = $r->address_street_1;

                            if (isset($request->address_street_2))
                                $primary_address['street-2'] = $r->address_street_2;

                            $primary_address['postal-code'] = $r->address_postal_code;
                            $primary_address['city'] = $r->address_city;
                            $primary_address['region'] = $r->address_region;
                            $primary_address['country'] = $r->address_country;

                            $owner['primary-phone-number'] = $phone_number;
                            $owner['primary-address'] = $primary_address;


                            //CONTACTO RELACIONADO DE LA SUB EMPRESA

                            foreach ($sub_related as $subr){
                                $related_contact = [];
                                $related_contact['contact-type'] = 'natural_person';
                                $related_contact['name'] = $subr->name;
                                $related_contact['email'] = $subr->email;
                                $related_contact['tax-id-number'] = $subr->tax_number;
                                $related_contact['tax-country'] = $subr->tax_country;
                                $related_contact['account-roles'] =["owner"];
                                if (isset($subr->tax_state)) {
                                    $related_contact['tax_state'] = strtoupper($subr->tax_state);
                                }
                                $related_contact['date-of-birth'] = $subr->date_birth;

                                $related_contact['sex'] = $subr->sex;
                                $related_contact['label'] = $subr->label;

                                $related_contact_phone['country'] = $subr->country_phone_number;
                                $related_contact_phone['number'] = $subr->phone_number;
                                if (isset($subr->sms_phone_number))
                                    $related_contact_phone['sms'] = true;
                                else {
                                    $related_contact_phone['sms'] = false;
                                }

                                $related_contact_address['street-1'] = $subr->address_street_1;
                                if (isset($subr->address_street_2))
                                    $related_contact_address['street-2'] = $subr->address_street_2;
                                $related_contact_address['postal-code'] = $subr->address_postal_code;
                                $related_contact_address['city'] = $subr->address_city;
                                $related_contact_address['region'] = $subr->address_region;
                                $related_contact_address['country'] = $subr->address_country;
                                $related_contact['percent-ownership'] = $subr->percentage;


                                $related_contact['primary-phone-number'] = $related_contact_phone;
                                $related_contact['primary-address'] = $related_contact_address;

                                array_push($related_data,$related_contact);

                            }




                            $owner['related-contacts'] = $related_data;
                            $body['attributes'] = $owner;
                            $data['data'] = $body;



                            $header['Content-Type'] = 'application/json';

                            $response = Utils::curl('/v2/contacts', 'POST', json_encode($data), $header);

                            //Validación de errores, el primero es error de prime y el segundo error de CURL o de codigo
                            if (!isset($response['data'])) {
                                if (isset($response['errors'])){
                            throw new \Exception($response['errors'][0]['detail']);
                                }else {
                            throw new \Exception($response['message']);
                                }

                                $r->account_id = $userPrime->account_id;
                                $r->account_number =  $userPrime->account_number;
                                $r->status = 3;
                                $r->save();

                                foreach ($sub_related as $subr){

                                    $subr->account_id = $userPrime->account_id;
                                    $subr->account_number = $userPrime->account_number;
                                    $subr->status = 3;
                                    $subr->save();
                                }



                            }else{

                                $r->account_id = $userPrime->account_id;
                                $r->account_number =  $userPrime->account_number;
                                $r->contact_id = $response['data']['id'];
                                $r->status = 1;
                                $r->save();


                                $header['Content-Type'] = 'application/json';
                                $response2 = Utils::curl('/v2/contact-relationships?from-contact.id='.$r->contact_id, 'GET', null, $header);

                                $i=0;

                                foreach ($sub_related as $value){

                                    $id =str_ireplace('/v2/contacts/','',$response2['data'][$i]['relationships']['to-contact']['links']['related']);

                                    $value->account_id = $userPrime->account_id;
                                    $value->account_number = $userPrime->account_number;
                                    $value->contact_id = $id;
                                    $value->status = 1;
                                    $value->save();

                                    $i++;
                                }


                            }

//                        RELATIONSHIP de SUB EMPRESA
                            $body=[];
                            $owner=[];
                            $body['type'] = "contact-relationships";
                            if($cr != null){
                                $owner['from-contact-id'] = $cr->contact_id;
                            }else{
                                $owner['from-contact-id'] = $userPrime->contact_id;
                            }
                            $owner['to-contact-id'] =  $r->contact_id;
                            $owner['percent-ownership'] =  $r->percentage;
                            $owner['label'] = $r->label;

                            $body['attributes'] = $owner;

                            $data['data'] = $body;

                            $header['Content-Type'] = 'application/json';

                            $response = Utils::curl('/v2/contact-relationships', 'POST', json_encode($data), $header);
//                        $response2 = Utils::curl('/v2/contact-relationships?from-contact.id='.$userPrime->contact_id, 'GET', null, $header);
                            if (!isset($response['data'])) {
                                if (isset($response['errors'])){
//                            throw new \Exception($response['errors'][0]['detail']);
                                }else {
//                            throw new \Exception($response['message']);
                                }

                            }else{
                                $r->relationship_id = $response['data']['id'];
                                $r->save();

//                     RELATIONSHIP de SUB CONTACTO POR SUB EMPRESA
                                $header['Content-Type'] = 'application/json';
                                $response2 = Utils::curl('/v2/contact-relationships?from-contact.id='.$r->contact_id, 'GET', null, $header);

                                $i=0;
                                foreach ($sub_related as $value){

                                    $value->relationship_id = $response2['data'][$i]['id'];
                                    $value->save();

                                    $i++;
                                }



                            }

                        }


                    }


                }

            }


            return response()->json(['ok' => true,]);


        }catch(\Exception $e){

            return response()->json(['ok' => false, 'message' => $e->getMessage(), 'linea' => $e->getLine()]);

        }
    }
    public function reenviar_contactos(Request $request){

        try {

            $company_relates = prime_trust_contacts::find($request->id);

            $userPrime =prime_trust_contacts::where('account_id', $company_relates->account_id)
                ->where('subContact', 0)
                ->first();

            $body=[];


            $sub_related = prime_trust_contacts::where('account_id', $company_relates->account_id)
                ->where('subContact', 1)
                ->where('subCompany_id', $company_relates->id)
                ->first();



            $attributes = [];
            $related_data = [];
            $owner = [];
            $related_contact = [];

             //Información de la SUB - empresa
             $body['type'] = "contact";
             $owner['contact-type'] = 'company';
             $owner['account-id'] =  $company_relates->account_id;
             $owner['account-roles'] = ["owner"];
             $owner['name'] = $company_relates->name;
             $owner['email'] = $company_relates->email;
             $owner['tax-id-number'] = $company_relates->tax_number;
             $owner['tax-country'] = $company_relates->tax_country;
             if ($company_relates->tax_country == 'US') {
                 $owner['tax-state'] = strtoupper($company_relates->tax_state);
             }
             $owner['region-of-formation'] = $company_relates->region_formation;

             $phone_number['number'] = $company_relates->phone_number;
             if (isset($company_relates->sms_phone_number))
                 $phone_number['sms'] = true;
             else {
                 $phone_number['sms'] = false;
             }

             $primary_address['street-1'] = $company_relates->address_street_1;

             if (isset($request->address_street_2))
                 $primary_address['street-2'] = $company_relates->address_street_2;

             $primary_address['postal-code'] = $company_relates->address_postal_code;
             $primary_address['city'] = $company_relates->address_city;
             $primary_address['region'] = $company_relates->address_region;
             $primary_address['country'] = $company_relates->address_country;

             $owner['primary-phone-number'] = $phone_number;
             $owner['primary-address'] = $primary_address;


             //CONTACTO RELACIONADO DE LA SUB EMPRESA
             $related_contact['contact-type'] = 'natural_person';
             $related_contact['name'] = $sub_related->name;
             $related_contact['email'] = $sub_related->email;
             $related_contact['tax-id-number'] = $sub_related->tax_number;
             $related_contact['tax-country'] = $sub_related->tax_country;
             $related_contact['account-roles'] = ["owner"];
             if ($sub_related->tax_country == 'US') {
                 $related_contact['tax_state'] = strtoupper($sub_related->tax_state);
             }
             $related_contact['date-of-birth'] = $sub_related->date_birth;

             $related_contact['sex'] = $sub_related->sex;
             $related_contact['label'] = $sub_related->label;

             $related_contact_phone['country'] = $sub_related->country_phone_number;
             $related_contact_phone['number'] = $sub_related->phone_number;
             if (isset($sub_related->sms_phone_number))
                 $related_contact_phone['sms'] = true;
             else {
                 $related_contact_phone['sms'] = false;
             }

             $related_contact_address['street-1'] = $sub_related->address_street_1;
             if (isset($sub_related->address_street_2))
                 $related_contact_address['street-2'] = $sub_related->address_street_2;
             $related_contact_address['postal-code'] = $sub_related->address_postal_code;
             $related_contact_address['city'] = $sub_related->address_city;
             $related_contact_address['region'] = $sub_related->address_region;
             $related_contact_address['country'] = $sub_related->address_country;
             $related_contact['percent-ownership'] = $sub_related->percentage;


            $related_contact['primary-phone-number'] = $related_contact_phone;
            $related_contact['primary-address'] = $related_contact_address;
            array_push($related_data,$related_contact);

            $owner['related-contacts'] = $related_data;
            $body['attributes'] = $owner;
            $data['data'] = $body;

            $header['Content-Type'] = 'application/json';

            $response = Utils::curl('/v2/contacts', 'POST', json_encode($data), $header);

                //Validación de errores, el primero es error de prime y el segundo error de CURL o de codigo
                if (!isset($response['data'])) {
                    if (isset($response['errors'])){

                        throw new \Exception($response['errors'][0]['detail']);
                    }else {
                        throw new \Exception($response['message']);
                    }
                }


            $company_relates->contact_id = $response['data']['id'];
            $company_relates->status = 1;
            $company_relates->save();

            $sub_related->contact_id = $response['data']['id'];
            $sub_related->status = 1;
            $sub_related->save();


            //RELATIONSHIP de SUB EMPRESA
            $body=[];
            $body['type'] = "contact-relationships";
            $owner['from-contact-id'] = $userPrime->contact_id;
            $owner['to-contact-id'] =  $company_relates->contact_id;
            $owner['percent-ownership'] =  $company_relates->percentage;
            $owner['label'] = $company_relates->label;

            $body['attributes'] = $owner;

            $data['data'] = $body;


            $header['Content-Type'] = 'application/json';

            $response = Utils::curl('/v2/contact-relationships', 'POST', json_encode($data), $header);

            if (!isset($response['data'])) {
                if (isset($response['errors'])){
//                            throw new \Exception($response['errors'][0]['detail']);
                }else {
//                            throw new \Exception($response['message']);
                }

            }else{
                $company_relates->relationship_id = $response['data']['id'];
                $company_relates->save();

                $sub_related->relationship_id = $response['data']['id'];
                $sub_related->save();
            }

            return response()->json(['ok' => true]);


        }catch(\Exception $e){

            return response()->json(['ok' => false, 'message' => $e->getMessage(), 'linea' => $e->getLine()]);

        }
    }



    public function crear_auditoria($id_trx, $accion, $tran)
    {

        try {
            $usuario = Auth::user();


            switch ($tran) {
                case'CRIPTO':


                    $referencia = prime_trust_assets_trasactions::find($id_trx);

                    $audit = new prime_trust_audit();
                    $audit->user_id = $usuario->id;
                    $audit->accion = $accion;
                    $audit->ip = $_SERVER['REMOTE_ADDR'];
                    $audit->id_tranfer = $id_trx;
                    $audit->estatus = $referencia->trx_quotes_status;
                    $audit->user_nombre = $usuario->nombre . ' ' . $usuario->apellido;
                    $audit->user_email = $usuario->email;
                    $audit->tipo_tranfer = $referencia->trx_quotes_type;
                    $audit->tipo_transac = $tran;
                    $audit->save();
                    break;

                case'FIAT':

                    $referencia = prime_trust_cash_trasaction::find($id_trx);

                    $audit = new prime_trust_audit();
                    $audit->user_id = $usuario->id;
                    $audit->accion = $accion;
                    $audit->ip = $_SERVER['REMOTE_ADDR'];
                    $audit->id_tranfer = $id_trx;
                    $audit->estatus = $referencia->trx_status;
                    $audit->user_nombre = $usuario->nombre . ' ' . $usuario->apellido;
                    $audit->user_email = $usuario->email;
                    $audit->tipo_tranfer = $referencia->trx_type;
                    $audit->tipo_transac = $tran;
                    $audit->save();
                    break;

                case'NA':
                    $audit = new prime_trust_audit();
                    $audit->user_id = $usuario->id;
                    $audit->accion = $accion;
                    $audit->ip = $_SERVER['REMOTE_ADDR'];
                    $audit->id_tranfer = $id_trx;
                    $audit->estatus = 'No/Aplica';
                    $audit->user_nombre = $usuario->nombre . ' ' . $usuario->apellido;
                    $audit->user_email = $usuario->email;
                    $audit->tipo_tranfer = 'No/Aplica';
                    $audit->tipo_transac = $tran;
                    $audit->save();
                    break;

            }


        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }

    }


    /*
    * Funcion para obtener el saldo de todos las cuentas del usuario
    */
    public static function disbursableCash($contact)
    {
        try {

            if (!isset($contact)) {
                throw new \Exception('No se encontro el usuario especificado');
            }

            //Busqueda de la cuenta
            $response = Utils::curl(('/v2/accounts/' . $contact->account_id), 'GET', null, []);

            if (!isset($response['data'])) {
                if (isset($response['errors']))
                    throw new \Exception($response['errors'][0]['detail']);
                else {
                    throw new \Exception($response['message']);
                }
            }

            $urlCash = $response['data']['relationships']['account-cash-totals']['links']['related'];
            $urlAssets = $response['data']['relationships']['account-asset-totals']['links']['related'];
            //Busqueda del total de fondos
            $response2 = Utils::curl($urlCash, 'GET', null, []);

            if (!isset($response2['data'])) {
                if (isset($response2['errors']))
                    throw new \Exception($response2['errors'][0]['detail']);
                else {
                    throw new \Exception($response2['message']);
                }
            }

            $response3 = Utils::curl($urlAssets, 'GET', null, []);

            if (!isset($response3['data'])) {
                if (isset($response3['errors']))
                    throw new \Exception($response3['errors'][0]['detail']);
                else {
                    throw new \Exception($response3['message']);
                }
            }

            $assets = prime_trust_crypto_assets::where('status', 1)->get();

            $saldo = [];
            if (count($response2['data']) > 0) {
                foreach ($response2['data'] as $cuenta) {
                    $saldo[] = ['moneda' => $cuenta['attributes']['currency-type'], 'monto' => $cuenta['attributes']['disbursable']];
                }
            }
            if (count($response3['data']) > 0) {
                foreach ($response3['data'] as $crypto) {
                    foreach ($assets as $asset) {
                        if ($asset->name == $crypto['attributes']['name'])
                            $saldo[] = ['moneda' => $asset->asset_type, 'monto' => $crypto['attributes']['disbursable'], 'cold' => $crypto['attributes']['disbursable-cold'], 'hot' => $crypto['attributes']['disbursable-hot']];
                    }
                }
            }

            return $saldo;

        } catch (\Exception $e) {
            return ['ok' => false];
        }
    }



    /*
     * Funciones para borrar un usuario/empresa relacionado de prime trust y sus usuarios relacionados
     *
     * */

    public function delete_user_view($id){

        try{
            $title='Borrar Contacto Relacionado ';


            $contact = prime_trust_contacts::find($id);
            return view('mods.PrimeTrust.contactos.company.formDelete', compact('title', 'contact'));


        }catch(\Exception $e){

            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre.' '. $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();


            return response()->json(['ok' => false, 'message' => $e->getMessage(), 'linea' => $e->getLine()]);
        }

    }

    public function delete_user(Request $request){
        try {
            $contact = prime_trust_contacts::find($request->id);
            $contact->delete();


            $this->crear_auditoria(0, 'Se borro el contacto relacionado ' . $contact->name, 'NA');
            return response()->json(['ok' => true]);

        }catch(\Exception $e){

            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre.' '. $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();

            return response()->json(['ok' => false, 'message' => $e->getMessage(), 'linea' => $e->getLine()]);
        }
    }


    public function delete_contact_view($id){

        try{
            $title='Borrar Contacto Principal';


            $contact = prime_trust_contacts::find($id);

            return view('mods.PrimeTrust.contactos.formDeleteUser', compact('title', 'contact'));

        }catch(\Exception $e){

            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre.' '. $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();


            return response()->json(['ok' => false, 'message' => $e->getMessage(), 'linea' => $e->getLine()]);
        }

    }


    public function delete_contact(Request $request){

        try {
            $contact = prime_trust_contacts::find($request->id);
                if($contact->contact_type == 'company'){

                    $related = prime_trust_contacts::where('account_id', $contact->account_id )
                        ->where('subContact', 1)
                        ->get();

                    foreach ($related as $r){
                        $r->delete();
                    }
                    $contact->delete();

                }else{
                    $contact->delete();
                }


            $this->crear_auditoria(0, 'Se borro el Contacto principal ' . $contact->name, 'NA');

            return response()->json(['ok' => true]);


        }catch(\Exception $e){

            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre.' '. $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();

            return response()->json(['ok' => false, 'message' => $e->getMessage(), 'linea' => $e->getLine()]);
        }
    }



}
