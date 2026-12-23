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
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use PHPUnit\Exception;
use Yajra\DataTables\DataTables;
use Codedge\Fpdf\Fpdf\Fpdf;


class PrimeTrustController extends Controller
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
        $this->privileges['check_documento'] = true;
        $this->privileges['quotes'] = true;
        $this->privileges['compra'] = true;
        $this->privileges['venta'] = true;
        $this->privileges['show_deposit'] = true;
        $this->privileges['tranfer_internal'] = true;
        $this->privileges['tranfer_external'] = true;
        $this->privileges['reporte_transaccion'] = true;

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
            $attributes['name'] = $request->alias . "'s Account";
            $attributes['authorized-signature'] = $request->name;


            $owner['contact-type'] = 'natural_person';
            $owner['name'] = $request->name;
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
            $primary_address['region'] = $request->region;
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
            $usuario->name = $response['included'][0]['attributes']['name'];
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
                        'city' => $request->{'city_contacto'.$i},
                        'region' => $region,
                        'country' => $request->{'country_contacto'.$i },
                        'percentage' => $request->{'percentage_contacto'.$i },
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

            $date_birth =$request->date_birth1;

            $body['type'] = "account";

            $attributes = [];
            $attributes['account-type'] = 'custodial';
            $attributes['name'] = $request->alias . "'s Account";
            $attributes['authorized-signature'] = $request->authorized_signature;

            //Información de la empresa
            $owner['contact-type'] = 'company';
            $owner['name'] = $request->name;
            $owner['email'] = $request->email;
            $owner['tax-id-number'] = $request->tax_id;
            $owner['tax-country'] = $request->tax_country;
            if (isset($request->tax_state)) {
                $owner['tax-state'] = strtoupper($request->tax_state);
            }
            $owner['region-of-formation'] = $request->region_formation;

            $phone_number['country'] = $request->phone_country;
            $phone_number['number'] = $request->phone_number;
            if (isset($request->sms_text))
                $phone_number['sms'] = true;
            else {
                $phone_number['sms'] = false;
            }

            $primary_address['street-1'] = $request->street1;

            if (isset($request->street2))
                $primary_address['street-2'] = $request->street2;

            $primary_address['postal-code'] = $request->postal_code;
            $primary_address['city'] = $request->city;
            $primary_address['region'] = $request->region;
            $primary_address['country'] = $request->country;

            $owner['primary-phone-number'] = $phone_number;
            $owner['primary-address'] = $primary_address;

            //Contacto asociado
            $related_data=[];


            for($i=1; $i <= count($arrayData); $i++ ){
                $related_contact = [];
                if($arrayData[$i]['contact-type'] == 'company'){

                    $related_contact['contact-type'] = 'company';
                    $related_contact['name'] = $arrayData[$i]['name'];
                    $related_contact['email'] = $arrayData[$i]['email'];
                    $related_contact['tax-id-number'] = $arrayData[$i]['tax-id-number'];
                    $related_contact['tax-country'] = $arrayData[$i]['tax-country'];
                    if (isset($arrayData[$i]['tax_state_contacto'])) {
                        $related_contact['tax_state_contacto'] = strtoupper($arrayData[$i]['tax_state_contacto']);
                    }

                    $related_contact['label'] = $arrayData[$i]['label'];
                    $related_contact['region-of-formation'] = $arrayData[$i]['region-of-formation'];

                    $related_contact_phone['country'] = $arrayData[$i]['phone_country_contacto'];
                    $related_contact_phone['number'] = $arrayData[$i]['number'];
                    if (isset($arrayData[$i]['sms']))
                        $related_contact_phone['sms'] = true;
                    else {
                        $related_contact_phone['sms'] = false;
                    }

                    $related_contact_address['street-1'] = $arrayData[$i]['street-1'];
                    if (isset($arrayData[$i]['street-2']))
                        $related_contact_address['street-2'] = $arrayData[$i]['street-2'];
                    $related_contact_address['postal-code'] = $arrayData[$i]['postal-code'];
                    $related_contact_address['city'] = $arrayData[$i]['city'];
                    $related_contact_address['region'] = $arrayData[$i]['region'];
                    $related_contact_address['country'] = $arrayData[$i]['country'];
                    $related_contact['percent-ownership'] = $arrayData[$i]['percentage'];

                    $related_contact['primary-phone-number'] = $related_contact_phone;
                    $related_contact['primary-address'] = $related_contact_address;



                }else{
                    $related_contact['contact-type'] = 'natural_person';
                    $related_contact['name'] = $arrayData[$i]['name'];
                    $related_contact['email'] = $arrayData[$i]['email'];
                    $related_contact['tax-id-number'] = $arrayData[$i]['tax-id-number'];
                    $related_contact['tax-country'] = $arrayData[$i]['tax-country'];
                    if (isset($arrayData[$i]['tax_state_contacto'])) {
                        $related_contact['tax_state_contacto'] = strtoupper($arrayData[$i]['tax_state_contacto']);
                    }
                    $related_contact['date-of-birth'] = $arrayData[$i]['date-of-birth'];

                    $related_contact['sex'] = $arrayData[$i]['sex'];
                    $related_contact['label'] = $arrayData[$i]['label'];

                    $related_contact_phone['country'] = $arrayData[$i]['phone_country_contacto'];
                    $related_contact_phone['number'] = $arrayData[$i]['number'];
                    if (isset($arrayData[$i]['sms']))
                        $related_contact_phone['sms'] = true;
                    else {
                        $related_contact_phone['sms'] = false;
                    }

                    $related_contact_address['street-1'] = $arrayData[$i]['street-1'];
                    if (isset($arrayData[$i]['street-2']))
                        $related_contact_address['street-2'] = $arrayData[$i]['street-2'];
                    $related_contact_address['postal-code'] = $arrayData[$i]['postal-code'];
                    $related_contact_address['city'] = $arrayData[$i]['city'];
                    $related_contact_address['region'] = $arrayData[$i]['region'];
                    $related_contact_address['country'] = $arrayData[$i]['country'];
                    $related_contact['percent-ownership'] = $arrayData[$i]['percentage'];


                    $related_contact['primary-phone-number'] = $related_contact_phone;
                    $related_contact['primary-address'] = $related_contact_address;


                }

                array_push($related_data,$related_contact);

            }


            $owner['related-contacts'] = $related_data;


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

            //Contacto de la empresa
            $usuario = new prime_trust_contacts();
            $usuario->name = $response['included'][0]['attributes']['name'];
            $usuario->alias = $response['data']['attributes']['name'];
            $usuario->account_id = $response['data']['id'];
            $usuario->account_number = $response['data']['attributes']['number'];
            $usuario->contact_id = $response['included'][0]['id'];
            $usuario->contact_type = $response['included'][0]['attributes']['contact-type'];
            $usuario->email = $response['included'][0]['attributes']['email'];
            $usuario->sex = 'unspecified';
            $usuario->country_phone_number = $request->phone_country;
            $usuario->phone_number = $request->phone_number;
            $usuario->tax_number = $response['included'][0]['attributes']['tax-id-number'];
            $usuario->tax_country = $response['included'][0]['attributes']['tax-country'];
            if (isset($request->tax_state) && ($request->tax_country == 'US')) {
                $usuario->tax_state = $response['included'][0]['attributes']['tax-state'];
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
            $usuario->status = 1;
            $usuario->aml_cleared = 0;
            $usuario->cip_cleared = 0;
            $usuario->created_at = Carbon::now();
            $usuario->cpbn_cod_cli = $request->ebankUsers;

            $webhookCreation = $this->createWebhook($usuario);
            if (!$webhookCreation['ok']) {
                $usuario->status = 7;
                throw new \Exception('An error occurs during the creation of the contact');
            }

            $usuario->save();

            //Contacto asociado


            for($i=1; $i <= count($arrayData); $i++ ){
                if($arrayData[$i]['contact-type'] == 'company'){

                    $relatedContactCreate = new prime_trust_contacts();
                    $relatedContactCreate->name = $arrayData[$i]['name'];
                    $relatedContactCreate->alias =  $response['included'][0]['attributes']['name'] .' Related Contact';
                    $relatedContactCreate->account_id = $response['data']['id'];
                    $relatedContactCreate->account_number = $response['data']['attributes']['number'];
                    $relatedContactCreate->contact_id = $response['included'][1]['id'];
                    $relatedContactCreate->contact_type = 'company';
                    $relatedContactCreate->email = $arrayData[$i]['email'];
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
                    $relatedContactCreate->status = 1;
                    $relatedContactCreate->aml_cleared = 0;
                    $relatedContactCreate->cip_cleared = 0;
                    $relatedContactCreate->created_at = Carbon::now();
                    $relatedContactCreate->subContact = 1;
                    $relatedContactCreate->save();


                }else{
                    $relatedContactCreate = new prime_trust_contacts();
                    $relatedContactCreate->name = $arrayData[$i]['name'];
                    $relatedContactCreate->alias = $response['included'][0]['attributes']['name'] .' Related Contact';
                    $relatedContactCreate->account_id = $response['data']['id'];
                    $relatedContactCreate->account_number = $response['data']['attributes']['number'];
                    $relatedContactCreate->contact_id = $response['included'][1]['id'];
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
                    $relatedContactCreate->status = 1;
                    $relatedContactCreate->aml_cleared = 0;
                    $relatedContactCreate->cip_cleared = 0;
                    $relatedContactCreate->created_at = Carbon::now();
                    $relatedContactCreate->subContact = 1;
                    $relatedContactCreate->save();


                }

            }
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

            $response = Utils::curl($response['included'][1]['relationships']['to-contact-relationships']['links']['related'], 'GET', null, $header);

            //Validación de errores, el primero es error de prime y el segundo error de CURL o de codigo
            if (!isset($response['data'])) {
                if (isset($response['errors']))
                    throw new \Exception($response['errors'][0]['detail']);
                else {
                    throw new \Exception($response['message']);
                }
            }
            $relatedContactCreate->relationship_id = $response['data'][0]['id'];
            $relatedContactCreate->percentage = $response['data'][0]['attributes']['percent-ownership'];
            $relatedContactCreate->save();

            $this->crear_auditoria(0, 'Creacion Del usuario Juridico: ' . $usuario->name, 'NO');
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



    public function index()
    {
        $user = Auth::user();
        $title = $this->title;
        $description = $this->description;
        $privileges = $this->privileges;

        return view('mods.PrimeTrust.index', compact('title', 'description', 'privileges', 'user'));
    }

    public function tranfer_records(Request $request)
    {
        try {

            $model = prime_trust_cash_trasaction::select('prime_trust_cash_trasaction.id','prime_trust_cash_trasaction.created_at','prime_trust_cash_trasaction.trx_contact','prime_trust_cash_trasaction.trx_type','prime_trust_cash_trasaction.trx_status','prime_trust_cash_trasaction.trx_id','prime_trust_cash_trasaction.trx_account_number','prime_trust_cash_trasaction.trx_amount','prime_trust_cash_trasaction.trx_currency', 'prime_trust_cash_trasaction.trx_receptor_contact_id')
            ->whereIn('trx_type', [1,2,3])
                ->with(['contacto'=>function($query){
                    $query->select('prime_trust_contacts.id','prime_trust_contacts.name','prime_trust_contacts.account_number','prime_trust_contacts.contact_id');
                }, 'contacto2'=>function($query){
                    $query->select('prime_trust_contacts.name', 'prime_trust_contacts.contact_id');
                }])->orderBy('prime_trust_cash_trasaction.id','desc');


            if ($request->d != null) {
                $desde = Carbon::createFromFormat("d.m.Y", $request->d);
                $model->where('prime_trust_cash_trasaction.created_at', '>=', $desde->format('Y-m-d'));
            }

            if ($request->h != null) {
                $hasta = Carbon::createFromFormat("d.m.Y", $request->h);
                if ($request->h == $request->d) {
                    $model->where('prime_trust_cash_trasaction.created_at', '<', $hasta->addDay()->format('Y-m-d'));
                } else {
                    $model->where('prime_trust_cash_trasaction.created_at', '<=', $hasta->format('Y-m-d'));
                }
            }

            return Datatables::of($model)->make();

        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'message' => 'Error en la busqueda de los registros de tranferencia']);
        }
    }

    public function internalTransferView()
    {

        $title = 'Transferencia Interna';
        $method = 'crear';
        $route = 'Prime_trust.tranfer.internal.store';
        return view('mods.PrimeTrust.transfer.form_interno', compact('title','method','route'));
    }

    public function internalTransferStore(Request $request)
    {
        try {
            $model1 = prime_trust_contacts::find($request->contacto_resultado);

            $saldoPrime = $this->balanceFromAccount($model1, 'cash');
            $usd = [];
            foreach ($saldoPrime as $saldo) {

                if ($saldo['moneda'] == 'USD') {

                    $usd = [
                        'monto' => $saldo['monto'],
                        'moneda' => $saldo['moneda'],
                    ];
                    break;
                }
            }
            if ($request->monto <= $usd['monto']) {

                $model2 = prime_trust_contacts::find($request->contacto2_resultado);


                if (!isset($model1) || !isset($model2)) {
                    throw new \Exception('No se encontró al usuario');
                }

                if (!isset($request->monto))
                    throw new \Exception('No se especificó un monto');

                $deposito = new prime_trust_cash_internal_trasaction();
                $deposito->from_account_id = $model1->account_id;
                $deposito->to_account_id = $model2->account_id;
                $deposito->status = 'confirmacion';
                $deposito->amount = $request->monto;
                $deposito->reference = $request->referencia;
                $deposito->currency = 'USD';
                $deposito->save();

                $trx = new prime_trust_cash_trasaction();
                $trx->trx_id = $deposito->id;
                $trx->trx_type = 2;
                $trx->trx_contact = $model1->contact_id;
                $trx->trx_receptor_contact_id = $model2->contact_id;
                $trx->trx_amount = $request->monto;
                $trx->trx_account_number = $model1->account_number;
                $trx->trx_currency = 'USD';
                $trx->trx_status = 'confirmacion';
                $trx->save();

                $this->crear_auditoria($trx->id_trx, 'Creacion de Transferencia Interna', 'FIAT');


                return response()->json(['ok' => true]);
            }else {
                throw new \Exception('Saldo insuficiente para llevar a cabo la operación');
            }

        } catch (\Exception $e) {
            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre.' '. $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();

            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }
    }

    public function externalWireView()
    {
        $title = 'External Wire Transfer';

        $countries = Tpaises::orderBy('CPAIS', 'asc')->get();

        $countryFormated = [];
        foreach ($countries as $country) {
            $countryFormated[$country->descripcion] = $country->cpais;
        }

        $countries = $countryFormated;

        $route = 'Prime_trust.tranfer.external.wire.store';
        $method = 'create';
        return view('mods.PrimeTrust.transfer.form_wire_externo', compact('title', 'countries','route','method'));

    }

    public function externalWireStore(Request $request)
    {
        try {

            if (!isset($request->contacto_resultado))
                throw new \Exception('Usuario no especificado');

            $model = prime_trust_contacts::find($request->contacto_resultado);

            if (!isset($model)) {
                throw new \Exception('No se encontró al usuario');
            }

            $saldoPrime = $this->balanceFromAccount($model, 'cash');;

            $usd = [];
            foreach ($saldoPrime as $saldo) {

                if ($saldo['moneda'] == 'USD') {
                    $usd = [
                        'monto' => $saldo['monto'],
                        'moneda' => $saldo['moneda'],
                    ];
                    break;
                }
            }

//            $montoCom = Utils::montoComisionPrimeTrust(($request->tranfer_type == 'wire'? 'wire-domestic-out': 'wire-int-out') ,$request->amount);
//
//            if (!$montoCom['ok'])
//                throw new \Exception($montoCom['message']);

//            $montoTotal = $request->amount + $montoCom['monto'];
            $montoTotal = $request->amount ;

            if ($montoTotal <= $usd['monto']) {

                $tranfer = new prime_trust_external_trasaction();
                $tranfer->contact_id = $model->contact_id;
                $tranfer->bank_account_name = $request->account_holder;
                $tranfer->bank_account_number = $request->account_number;
                $tranfer->routing_number = $request->routing_number;
                $tranfer->type = $request->tranfer_type;
                $tranfer->status = 'confirmacion';
//                $tranfer->comision = $montoCom['comisionCB'];

                //Campos obligatorios
                $benefAddress['country'] = $request->country;
                $benefAddress['city'] = $request->city;
                $benefAddress['street-1'] = $request->street1;

                if (isset($request->postal_code))
                    $benefAddress['postal-code'] = $request->postal_code;
                if (isset($request->region))
                    $benefAddress['region'] = $request->region;
                if (isset($request->street2))
                    $benefAddress['street-2'] = $request->street2;

                $benefAddress = json_encode($benefAddress);


                if ($request->country_bank && $request->city_bank && $request->region_bank && $request->street1_bank && $request->postal_bank) {

                    //Campos obligatorios
                    $bankAddress['country'] = $request->country_bank;
                    $bankAddress['city'] = $request->city_bank;
                    $bankAddress['street-1'] = $request->street1_bank;

                    if (isset($request->postal_bank))
                        $bankAddress['postal-code'] = $request->postal_bank;
                    if (isset($request->region_bank))
                        $bankAddress['region'] = $request->region_bank;
                    if (isset($request->street2_bank))
                        $bankAddress['street-2'] = $request->street2_bank;

                    $bankAddress = json_encode($bankAddress);

                }
//                elseif ($request->country_bank || $request->city_bank || $request->region_bank || $request->street1_bank || $request->postal_bank) {
//                    throw new \Exception('Información del banco incompleto');
//                }


                if ($request->intermediary_bank_name && $request->intermediary_account_number && $request->intermediary_routing) {

                    //Campos obligatorios
                    $interAddress['country'] = $request->intermediary_country_bank;
                    $interAddress['city'] = $request->intermediary_city_bank;
                    $interAddress['street-1'] = $request->intermediary_street1;

                    if (isset($request->intermediary_bank_postal))
                        $interAddress['postal-code'] = $request->intermediary_bank_postal;
                    if (isset($request->intermediary_region_bank))
                        $interAddress['region'] = $request->intermediary_region_bank;
                    if (isset($request->intermediary_street2))
                        $interAddress['street-2'] = $request->intermediary_street2;

                    $interAddress = json_encode($interAddress);

                }
//                elseif ($request->intermediary_bank_name || $request->intermediary_account_number || $request->intermediary_country_bank || $request->intermediary_city_bank || $request->intermediary_street1 || $request->intermediary_routing) {
//                    throw new \Exception('Informacion de banco intermediario incompleta');
//                }

                $tranfer->amount = $request->amount;
                $tranfer->currency = 'USD';
                $tranfer->reference = $request->reference_trans ?? null;
                $tranfer->benef_address = $benefAddress;
                $tranfer->futher_benef_name = $request->benef_account_name ?? null;
                $tranfer->futher_benef_account = $request->benef_account_number ?? null;
                if ($request->tranfer_type == 'wire_international') {
                    $tranfer->bank_name = $request->bank_name;
                    $tranfer->iban = $request->iban ?? null;
                    $tranfer->bank_address = $bankAddress ?? null;
                    $tranfer->intermediary_bank_name = $request->intermediary_bank_name ?? null;
                    $tranfer->intermediary_bank_account = $request->intermediary_account_number ?? null;
                    $tranfer->intermediary_bank_reference = $request->intermediary_bank_reference ?? null;
                    $tranfer->intermediary_bank_address = $interAddress ?? null;
                    $tranfer->intermediary_bank_routing = $request->intermediary_routing ?? null;
                }
                $tranfer->save();


                $trx = new prime_trust_cash_trasaction();
                $trx->trx_id = $tranfer->id;
                $trx->trx_type = 3;
                $trx->trx_contact = $tranfer->contact_id;
                $trx->trx_amount = $request->amount;
                $trx->trx_account_number = $model->account_number;
                $trx->trx_currency = $tranfer->currency;
                $trx->trx_status = $tranfer->status;
                $trx->save();

                $this->crear_auditoria($trx->id_trx, 'Creacion de Transferencia Externa', 'FIAT');


                return response()->json(['ok' => true]);

            } else {
                throw new \Exception('Saldo insuficiente para llevar a cabo la operación');
            }
        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage(), 'ln' => $e->getLine()]);
        }
    }

    public function externalAchView()
    {
        $title = 'External ACH Transfer';
        $method = 'create';
        $route = 'Prime_trust.tranfer.external.ach.store';
        return view('mods.PrimeTrust.transfer.form_ach_externo', compact('title','method','route'));
    }

    public function externalAchStore(Request $request)
    {

        try {

            $model = prime_trust_contacts::find($request->contacto_resultado);
            if (!isset($model)) {
                throw new \Exception('No se encontró al usuario');
            }

            $saldoPrime = $this->balanceFromAccount($model, 'cash');

            $usd = [];
            foreach ($saldoPrime as $saldo) {

                if ($saldo['moneda'] == 'USD') {
                    $usd = [
                        'monto' => $saldo['monto'],
                        'moneda' => $saldo['moneda'],
                    ];
                    break;
                }
            }

            $montoCom = Utils::montoComisionPrimeTrust('ach-out' ,$request->amount);

            if (!$montoCom['ok'])
                throw new \Exception($montoCom['message']);

//            $montoTotal = $request->amount + $montoCom['monto'];
            $montoTotal = $request->amount;

            if ($montoTotal <= $usd['monto']) {

                $tranfer = new prime_trust_external_trasaction();
                $tranfer->contact_id = $model->contact_id;
                $tranfer->bank_account_name = $request->account_holder;
                $tranfer->bank_account_number = $request->account_number;
                $tranfer->routing_number = $request->routing_number;
                $tranfer->type = 'ach';
                $tranfer->ach_check_type = $request->check_type;
                $tranfer->bank_account_type = $request->account_type;
                $tranfer->status = 'confirmacion';
                $tranfer->amount = $request->amount;
                $tranfer->comision = $montoCom['comisionCB'];
                $tranfer->currency = 'USD';
                $tranfer->reference = $request->reference_trans ?? null;
                $tranfer->save();

                $trx = new prime_trust_cash_trasaction();
                $trx->trx_id = $tranfer->id;
                $trx->trx_type = 3;
                $trx->trx_contact = $tranfer->contact_id;
                $trx->trx_amount = $tranfer->amount;
                $trx->trx_account_number = $model->account_number;
                $trx->trx_currency = $tranfer->currency;
                $trx->trx_status = $tranfer->status;
                $trx->save();

                $this->crear_auditoria($trx->id, 'Creacion de Transferencia ACH', 'FIAT');


                return response()->json(['ok' => true]);
            } else {
                throw new \Exception('Saldo insuficiente para llevar a cabo la operación');
            }

        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }
    }

    public function createTranferExternal(Request $request)
    {
        try {
            $model = prime_trust_contacts::find($request->contacto);

            if (!isset($model)) {
                throw new \Exception('No se encontró al usuario');
            }

            //Creacion del metodo de la transferencia
            $body['type'] = "funds-transfer-methods";

            $attributes = [];
            $attributes['contact-id'] = $model->contact_id;
            $attributes['bank-account-name'] = $request->name_deposit;
            $attributes['bank-account-number'] = $request->account_number;
            $attributes['routing-number'] = $request->routing_number;
            $attributes['funds-transfer-type'] = 'wire';


            $body['attributes'] = $attributes;

            $data['data'] = $body;

            $header['Content-Type'] = 'application/json';

            $response1 = Utils::curl('/v2/funds-transfer-methods', 'POST', json_encode($data), $header);

            if (!isset($response1['data'])) {
                if (isset($response1['errors']))
                    throw new \Exception($response1['errors'][0]['detail']);
                else {
                    throw new \Exception($response1['message']);
                }
            }

            $tranfer = new prime_trust_external_trasaction();
            $tranfer->funds_tranfer_id = $response1['data']['id'];
            $tranfer->contact_id = $model->contact_id;
            $tranfer->bank_account_name = $request->name_deposit;
            $tranfer->bank_account_number = $request->account_number;
            $tranfer->routing_number = $request->routing_number;
            $tranfer->type = $request->deposit_type;
            $tranfer->status = 'Creacion de método';
            $tranfer->save();

//            //Segunda api para concretar la transferencia

            $body['type'] = "disbursements";

            $attributes = [];
            $attributes['account-id'] = $model->account_id;
            $attributes['amount'] = $request->monto;
            $attributes['funds-transfer-method-id'] = $tranfer->funds_tranfer_id;

            if (isset($request->reference)) {
                $attributes['reference'] = $request->reference;
            }

            $body['attributes'] = $attributes;

            $data['data'] = $body;

            $header['Content-Type'] = 'application/json';

            $response2 = Utils::curl('/v2/disbursements?include=funds-transfer,disbursement-authorization', 'POST', json_encode($data), $header);

            if (!isset($response2['data'])) {
                if (isset($response2['errors']))
                    throw new \Exception($response2['errors'][0]['detail']);
                else {
                    throw new \Exception($response2['message']);
                }
            }

            $tranfer->status = $response2['data']['attributes']['status'];
            $tranfer->disbursements_id = $response2['data']['id'];
            $tranfer->amount = $request->monto;
            $tranfer->currency = $response2['data']['attributes']['currency-type'];
            $tranfer->reference = $request->reference;
            $tranfer->funds_tranfer_outgoing_id = $response2['included'][0]['id'];
            $tranfer->authorization_id = $response2['included'][1]['id'];
            $tranfer->authorization_status = 'pending';
            $tranfer->save();


            $trx = new prime_trust_cash_trasaction();
            $trx->trx_id = $tranfer->id;
            $trx->trx_type = 3;
            $trx->trx_contact = $tranfer->contact_id;
            $trx->trx_amount = number_format($tranfer->amount, 2);
            $trx->trx_account_number = $model->account_number;
            $trx->trx_currency = $tranfer->currency;
            $trx->trx_status = $tranfer->status;
            $trx->save();

            $this->crear_auditoria($trx->id_trx, 'Creacion de Transferencia Externa', 'FIAT');


            return response()->json(['ok' => true]);

        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }
    }


    public function buscar_contactos(Request $request)
    {
        try {

            $contactos = prime_trust_contacts::select('id', 'name')->where('name', 'LIKE', '%' . $request->usuario . '%')->where('status', 5)->where('subContact', 0)->limit(500)->get();

            return response()->json(['ok' => true, 'contactos' => $contactos]);

        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }

    }


    public function quote_view()
    {

        $title = 'Quotes Prime Trust';

//        $array = $this->searchAssets();
        $array [0] = [
            'id' => '798debbc-ec84-43ea-8096-13e2ebcf4749',
            'asset_name' => 'bitcoin',
        ];

        return view('mods.PrimeTrust.quotes.form', compact('title', 'array'));
    }

    public function creteTranferExternalACH(Request $request)
    {

        try {
            $model = prime_trust_contacts::find($request->contacto);


            if (!isset($model)) {
                throw new \Exception('No se encontró al usuario');
            }

            //Creacion del metodo de la transferencia

            $curl = curl_init();

            curl_setopt_array($curl, array(
                CURLOPT_URL => 'https://sandbox.primetrust.com/v2/funds-transfer-methods',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 0,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_POSTFIELDS => '{
                "data" : {
                    "type" : "funds-transfer-methods",
                    "attributes" : {
                        "contact-id" : "' . $model->contact_id . '",
                        "bank-account-name" : "' . $request->name_deposit . '",
                        "routing-number" : "' . $request->routing_number . '",
                        "ip-address" : "' . $_SERVER['REMOTE_ADDR'] . '",
                        "bank-account-type" : "checking",
                        "bank-account-number" : "' . $request->account_number . '",
                        "ach-check-type" : "personal",
                        "funds-transfer-type" : "ach"
                    }
                }
            }',
                CURLOPT_HTTPHEADER => array(
                    'Content-Type: application/json',
                    'Authorization: Bearer eyJhbGciOiJIUzI1NiJ9.eyJhdXRoX3NlY3JldCI6IjE2N2Y0MjQ4LWE5ODQtNDk0My05YTZiLTBhNDQ2YjdlZDgxMSIsInVzZXJfZ3JvdXBzIjpbXSwibm93IjoxNjUxMjU0Mzg2LCJleHAiOjE2NTE4NTkxODZ9.06h5XaNzgcqSGL8f43cc8vwJf4bJKBJQRyYYdoozY30'
                ),
            ));

            $response1 = curl_exec($curl);


            if (curl_error($curl)) {
                echo "ERROR: " . curl_error($curl);
                throw new \Exception("Error en el curl: " . curl_error($curl));
            }

            curl_close($curl);

            $response1 = json_decode($response1, true);


            if (!isset($response1['data'])) {
                throw new \Exception($response1['errors'][0]['detail']);
            }

            $tranfer = new adm_transferences_prime_trust();
            $tranfer->method_id = $response1['data']['id'];
            $tranfer->routing_number = $request->routing_number;
            $tranfer->ip_address = $_SERVER['REMOTE_ADDR'];
            $tranfer->contact_id = $model->contact_id;
            $tranfer->account_number = $request->account_number;
            $tranfer->name_deposit = $request->name_deposit;
            $tranfer->status = 'Aprobado paso 1';


//            //Segunda api para concretar la transferencia

            $curl2 = curl_init();
            curl_setopt_array($curl2, array(
                CURLOPT_URL => 'https://sandbox.primetrust.com/v2/disbursements',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 0,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_POSTFIELDS => '{
                "data": {
                    "type": "disbursements",
                    "attributes": {
                        "account-id": "' . $model->account_id . '",
                        "amount": "' . $request->monto . '",
                        "funds-transfer-method-id": "' . $tranfer->method_id . '"
                    }
                }
            }',
                CURLOPT_HTTPHEADER => array(
                    'Content-Type: application/json',
                    'Authorization: Bearer eyJhbGciOiJIUzI1NiJ9.eyJhdXRoX3NlY3JldCI6IjE2N2Y0MjQ4LWE5ODQtNDk0My05YTZiLTBhNDQ2YjdlZDgxMSIsInVzZXJfZ3JvdXBzIjpbXSwibm93IjoxNjUxMjU0Mzg2LCJleHAiOjE2NTE4NTkxODZ9.06h5XaNzgcqSGL8f43cc8vwJf4bJKBJQRyYYdoozY30'
                ),
            ));

            $response2 = curl_exec($curl2);

            curl_close($curl2);

            $response2 = json_decode($response2, true);

            if (!isset($response2['data'])) {
                throw new \Exception($response2['errors'][0]['detail']);
            }

            $tranfer->status = $response2['data']['attributes']['status'];
            $tranfer->disbursements_id = $request->routing_number;
            $tranfer->amount = $request->monto;
            $tranfer->currency = $response2['data']['attributes']['currency-type'];
            $tranfer->save();

            return response()->json(['ok' => true]);


        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }
    }

    public function editTranferView($id_trx){
        try{
            $trx= prime_trust_cash_trasaction::select('trx_status','trx_id','trx_type')->find($id_trx);

            if (!isset($trx))
                throw new \Exception('Referencia a la transacción no encontrada');

            if ($trx->trx_status == 'confirmacion'){
                $trasaction = '';
                $contactEmisor = '';
                $contactReceptor = '';
                $title = 'Editar Transacción';
//                La transacción de tipo 2 es interna y tipo 3 es externa
                switch ($trx->trx_type){
                    case '2':
                        $trasaction = prime_trust_cash_internal_trasaction::find($trx->trx_id);

                        if (!isset($trasaction))
                            throw new \Exception('Transacción no encontrada');

                        $contactEmisor = prime_trust_contacts::where('account_id',$trasaction->from_account_id)->first();

                        $contactReceptor = prime_trust_contacts::where('account_id',$trasaction->to_account_id)->first();

                        if(!isset($contactEmisor) || !isset($contactReceptor)){
                            throw new \Exception('Usuario de Prime Trust no encontrados');
                        }

                        $view = 'mods.PrimeTrust.transfer.form_interno';
                        break;
                    case '3':
                        $trasaction = prime_trust_external_trasaction::find($trx->trx_id);

                        if (!isset($trasaction))
                            throw new \Exception('Transacción no encontrada');

                        $contactEmisor = prime_trust_contacts::where('contact_id',$trasaction->contact_id)->first();

                        if(!isset($contactEmisor)){
                            throw new \Exception('Usuario de Prime Trust no encontrados');
                        }

                        $contactReceptor = '';

                        if ($trasaction->type == 'wire' || $trasaction->type == 'wire_international'){
                            $view = 'mods.PrimeTrust.transfer.form_wire_externo';
                        }else{
                            $view = 'mods.PrimeTrust.transfer.form_ach_externo';
                        }
                        break;
                    default:
                        throw new \Exception('Tipo de transacción desconocida');
                }
                $method = 'edit';
                $route = 'Prime_trust.editTranfer.store';

                $countries = Tpaises::orderBy('CPAIS', 'asc')->get();

                $countryFormated = [];
                foreach ($countries as $country) {
                    $countryFormated[$country->descripcion] = $country->cpais;
                }

                $countries = $countryFormated;
                return view($view,compact('title','id_trx','trasaction','method','route','contactEmisor','contactReceptor','countries'));
            }else{
                throw new \Exception('La transacción ya fue ejecutada');
            }
        }catch (\Exception $e){
            $message = $e->getMessage();
            return view('mods.PrimeTrust.errorModal',compact('message'));
        }
    }

    public function editTransferStore(Request $request){
        try{
            $trx= prime_trust_cash_trasaction::find($request->id_trx);

            if (!isset($trx))
                throw new \Exception('Referencia a la transacción no encontrada');

            if ($trx->trx_status == 'confirmacion'){
                switch ($trx->trx_type){
                    case '2':
                        $trasaction = prime_trust_cash_internal_trasaction::find($trx->trx_id);

                        if (!isset($trasaction))
                            throw new \Exception('Transacción no encontrada');

                        $trasaction->amount = $request->monto;
                        $trasaction->reference = $request->referencia;
                        $trasaction->save();
                        break;
                    case '3':
                        $trasaction = prime_trust_external_trasaction::find($trx->trx_id);

                        if (!isset($trasaction))
                            throw new \Exception('Transacción no encontrada');

                        if ($trasaction->type == 'ach'){
                            $trasaction->bank_account_name = $request->account_holder;
                            $trasaction->bank_account_number = $request->account_number;
                            $trasaction->routing_number = $request->routing_number;
                            $trasaction->ach_check_type = $request->check_type;
                            $trasaction->bank_account_type = $request->account_type;
                            $trasaction->amount = $request->amount;
                            $trasaction->currency = 'USD';
                            $trasaction->reference = $request->reference_trans ?? null ;
                            $trasaction->save();
                        }else{
                            $trasaction->bank_account_name = $request->account_holder;
                            $trasaction->bank_account_number = $request->account_number;
                            $trasaction->routing_number = $request->routing_number;
                            $trasaction->type = $request->tranfer_type;

                            //Campos obligatorios
                            $benefAddress['country'] = $request->country;
                            $benefAddress['city'] = $request->city;
                            $benefAddress['street-1'] = $request->street1;

                            if ($request->postal_code)
                                $benefAddress['postal-code'] = $request->postal_code;
                            if ($request->region)
                                $benefAddress['region'] = $request->region;
                            if ($request->street2)
                                $benefAddress['street-2'] = $request->street2;

                            $benefAddress = json_encode($benefAddress);


                            if ($request->country_bank && $request->city_bank && $request->region_bank && $request->street1_bank && $request->postal_bank) {

                                //Campos obligatorios
                                $bankAddress['country'] = $request->country_bank;
                                $bankAddress['city'] = $request->city_bank;
                                $bankAddress['street-1'] = $request->street1_bank;

                                if ($request->postal_bank)
                                    $bankAddress['postal-code'] = $request->postal_bank;
                                if ($request->region_bank)
                                    $bankAddress['region'] = $request->region_bank;
                                if ($request->street2_bank)
                                    $bankAddress['street-2'] = $request->street2_bank;

                                $bankAddress = json_encode($bankAddress);
                            } elseif ($request->country_bank || $request->city_bank || $request->region_bank || $request->street1_bank || $request->postal_bank) {
                                throw new \Exception('Informacion de banco incompleta');
                            }


                            if ($request->intermediary_bank_name && $request->intermediary_account_number && $request->intermediary_country_bank && $request->intermediary_city_bank && $request->intermediary_street1 && $request->intermediary_routing) {

                                //Campos obligatorios
                                $interAddress['country'] = $request->intermediary_country_bank;
                                $interAddress['city'] = $request->intermediary_city_bank;
                                $interAddress['street-1'] = $request->intermediary_street1;

                                if ($request->intermediary_bank_postal)
                                    $interAddress['postal-code'] = $request->intermediary_bank_postal;
                                if ($request->intermediary_region_bank)
                                    $interAddress['region'] = $request->intermediary_region_bank;
                                if ($request->intermediary_street2)
                                    $interAddress['street-2'] = $request->intermediary_street2;

                                $interAddress = json_encode($interAddress);

                            }

//                            elseif ($request->intermediary_bank_name || $request->intermediary_account_number || $request->intermediary_country_bank || $request->intermediary_city_bank || $request->intermediary_street1 || $request->intermediary_routing) {
//                                throw new \Exception('Informacion de banco intermediario incompleta');
//                            }

                            $trasaction->amount = $request->amount;
                            $trasaction->currency = 'USD';
                            $trasaction->reference = $request->reference_trans ?? null;
                            $trasaction->benef_address = $benefAddress;
                            $trasaction->futher_benef_name = $request->benef_account_name ?? null;
                            $trasaction->futher_benef_account = $request->benef_account_number ?? null;
                            if ($request->tranfer_type == 'wire_international') {
                                $trasaction->bank_name = $request->bank_name;
                                $trasaction->iban = $request->iban ?? null;
                                $trasaction->bank_address = $bankAddress ?? null;
                                $trasaction->intermediary_bank_name = $request->intermediary_bank_name ?? null;
                                $trasaction->intermediary_bank_account = $request->intermediary_account_number ?? null;
                                $trasaction->intermediary_bank_reference = $request->intermediary_bank_reference ?? null;
                                $trasaction->intermediary_bank_address = $interAddress ?? null;
                                $trasaction->intermediary_bank_routing = $request->intermediary_routing ?? null;
                            }else{
                                $trasaction->bank_name = null;
                                $trasaction->iban = null;
                                $trasaction->bank_address = null;
                                $trasaction->intermediary_bank_name = null;
                                $trasaction->intermediary_bank_account = null;
                                $trasaction->intermediary_bank_reference = null;
                                $trasaction->intermediary_bank_address = null;
                                $trasaction->intermediary_bank_routing = null;
                            }
                        }

                        $trasaction->save();
                }

                $trx->trx_amount = $request->monto ?? $request->amount;
                $trx->save();

                $this->crear_auditoria($request->id_trx, 'Edicion de Transferencia ', 'FIAT');


                return response()->json(['ok' => true]);
            }else{
                throw new \Exception('La transacción ya fue ejecutada');
            }
        }catch (\Exception $e){
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }
    }

    public function quote_index()
    {

        $title = 'Quotes';
        $privileges = $this->privileges;
        return view('mods.PrimeTrust.quotes.index', compact('title', 'privileges'));

    }

    public function quote_records()
    {

        try {

            $model = prime_trust_assets_trasactions::select('id as ref','trx_quotes_contact','created_at','trx_quotes_type','trx_quotes_id')->whereIn('trx_quotes_type',[4,5])
                ->with(
                    ['trades'=>function($trade){
                        $trade->select('id','amount','status','type','amount_usd', 'transaction_type');
                    },
                    'contacto' => function($contact){
                        $contact->select('contact_id','name','account_number');
                    }])->orderBy('prime_trust_assets_trasactions.id','desc');

            return Datatables::of($model)->make();

        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'message' => 'Error en la busqueda de los registros de Quotes']);
        }

    }

    public function searchAssets()
    {

        try {
            $flag = false;
            $url = '/v2/assets';
            $array = [];

            while (!$flag) {

                $header['Content-Type'] = 'application/json';

                $response = Utils::curl($url, 'GET', [], $header);

                if (!isset($response['data'])) {
                    if (isset($response['errors']))
                        throw new \Exception($response['errors'][0]['detail']);
                    else {
                        throw new \Exception($response['message']);
                    }
                }

                $data = $response['data'];
                $i = 0;
                foreach ($data as $d) {

                    if ($d['attributes']['asset-transfer-types']) {
                        array_push($array, [
                            'id' => $d['id'],
                            'asset_name' => $d['attributes']['asset-transfer-types']['0'],
                        ]);
                    }

                }

                if (isset($response['links']['next'])) {
                    $url = $response['links']['next'];
                } else {
                    $flag = true;
                }
            }

            return $array;
        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }
    }

    public function searchEspecificAsset($id)
    {
        try {

            $header['Content-Type'] = 'application/json';

            $response = Utils::curl('/v2/assets/' . $id, 'GET', [], $header);

            if (!isset($response['data'])) {
                if (isset($response['errors']))
                    throw new \Exception($response['errors'][0]['detail']);
                else {
                    throw new \Exception($response['message']);
                }
            }

            return $response['data'];

        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }
    }

    public function quote_deposit_create(Request $request)
    {

        try {

            if (!isset($request->contacto2) || !isset($request->asset)) {
                throw new \Exception('No se especificó la información solicitada');
            }

            $contact = prime_trust_contacts::find($request->contacto2);

//            $asset = $this->searchEspecificAsset($request->asset);
            $asset [0] = [
                'id' => '798debbc-ec84-43ea-8096-13e2ebcf4749',
                'asset_name' => 'bitcoin',
            ];

            if (!isset($contact))
                throw new \Exception('No se encontró al usuario solicitado');
            if ($asset == 'Error') {
                throw new \Exception('No se encontró el asset solicitado');
            }

            $body['type'] = "asset-transfer-methods";

            $attributes['label'] = $request->label;
            $attributes['asset-id'] = $asset['id'];
            $attributes['account-id'] = $contact->account_id;
            $attributes['contact-id'] = $contact->contact_id;
            $attributes['transfer-direction'] = 'incoming';
            $attributes['single-use'] = false;
            $attributes['asset-transfer-type'] = $asset['attributes']['asset-transfer-types'][0];


            $body['attributes'] = $attributes;

            $data['data'] = $body;

            $header['Content-Type'] = 'application/json';

            $response = Utils::curl('/v2/asset-transfer-methods', 'POST', json_encode($data), $header);

            if (!isset($response['data'])) {
                if (isset($response['errors']))
                    throw new \Exception($response['errors'][0]['detail']);
                else {
                    throw new \Exception($response['message']);
                }
            }

            $method = new prime_trust_crypto_tranfer_method();

            $method->tranfer_method_id = $response['data']['id'];
            $method->label = $response['data']['attributes']['label'];
            $method->contact_id = $contact->contact_id;
            $method->account_id = $contact->account_id;
            $method->asset_transfer_type = $asset['attributes']['asset-transfer-types'][0];
            $method->asset_id = $asset['id'];
            $method->wallet_address = $response['data']['attributes']['wallet-address'];
            $method->transfer_direction = $response['data']['attributes']['transfer-direction'];
            $method->save();

            return response()->json(['ok' => true, 'wallet' => $method->wallet_address, 'label' => $method->label]);

        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }
    }

    public function assetInternalView()
    {

        $title = 'Transferencia Interna de Assets';

        $cryptos = prime_trust_crypto_assets::where('status', 1)->get();

        $cryptoFormated = [];

        foreach ($cryptos as $cripto) {
            $cryptoFormated[$cripto->formated_name] = $cripto->asset_id;
        }

        $cryptos = $cryptoFormated;

        $method='create';
        $route='Prime_trust.asset.internal.store';
        return view('mods.PrimeTrust.assets.internal', compact('title', 'cryptos','method','route'));

    }

    public function assetInternalStore(Request $request)
    {

        try {
            if (!isset($request->contacto_resultado) || !isset($request->contacto2_resultado) || !isset($request->amount) || !isset($request->asset))
                throw new \Exception('No se especificó la información solicitada');

            $contactoEmisor = prime_trust_contacts::select('account_id', 'contact_id')->find($request->contacto_resultado);
            $contactoReceptor = prime_trust_contacts::select('account_id', 'contact_id')->find($request->contacto2_resultado);
            $asset = prime_trust_crypto_assets::where('asset_id', $request->asset)->where('status', 1)->first();

            if (!isset($contactoEmisor) || !isset($contactoReceptor))
                throw new \Exception('Contacto no encontrado');

            $internal = new prime_trust_asset_internal_trasaction();
            $internal->reference = $request->reference ?? null;
            $internal->status = 'confirmacion';
            $internal->amount = $request->amount;
            $internal->asset_id = $request->asset;
            $internal->acount_id_emisor = $contactoEmisor->account_id;
            $internal->acount_id_receptor = $contactoReceptor->account_id;
            $internal->hot = $request->wallet_type == 'hot' ? 1 : 0;
            $internal->save();

            $trx_quotes = new prime_trust_assets_trasactions();
            $trx_quotes->trx_quotes_type = 2;
            $trx_quotes->trx_quotes_id = $internal->id;
            $trx_quotes->trx_quotes_contact = $contactoEmisor->contact_id;
            $trx_quotes->trx_receptor_contact_id = $contactoReceptor->contact_id;
            $trx_quotes->trx_quotes_amount = $internal->amount;
            $trx_quotes->trx_quotes_w_a = $internal->acount_id_emisor;
            $trx_quotes->trx_quotes_asset_type = $asset->asset_type;
            $trx_quotes->trx_quotes_status = $internal->status;
            $trx_quotes->save();

            $this->crear_auditoria($trx_quotes->trx_quotes_id, 'Creacion de Transferencia Cripto Interna', 'CRIPTO');


            return response()->json(['ok' => true]);

        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }

    }

    public function assetExternalView()
    {

        $title = 'Transferencia externa de Criptomonedas';

        $cryptos = prime_trust_crypto_assets::where('status', 1)->get();

        $cryptoFormated = [];

        foreach ($cryptos as $cripto) {
            $cryptoFormated[$cripto->formated_name] = $cripto->asset_id;
        }

        $cryptos = $cryptoFormated;

        $route='Prime_trust.asset.external.store';
        $method='create';

        return view('mods.PrimeTrust.assets.external', compact('title', 'cryptos','route','method'));

    }

    public function assetExternalStore(Request $request)
    {

        try {
            if (!isset($request->contacto_resultado) || !isset($request->wallet) || !isset($request->label) || !isset($request->amount) || !isset($request->asset))
                throw new \Exception('No se especificó la información solicitada');

            $contactoEmisor = prime_trust_contacts::select('account_id', 'contact_id')->find($request->contacto_resultado);

            if (!isset($contactoEmisor))
                throw new \Exception('Contacto no encontrado');

            $crypto = prime_trust_crypto_assets::where('asset_id', $request->asset)->where('status', 1)->first();

            if (!isset($crypto))
                throw new \Exception('Crypto no permitida');

            $header['Content-Type'] = 'application/json';

            $assetConsult = Utils::curl('/v2/assets/' . $crypto->asset_id, 'GET', [], $header);

            if (!isset($assetConsult['data'])) {
                if (isset($assetConsult['errors']))
                    throw new \Exception($assetConsult['errors'][0]['detail']);
                else {
                    throw new \Exception($assetConsult['message']);
                }
            }

            $method = new prime_trust_crypto_tranfer_method();

            $method->label = $request->label;
            $method->contact_id = $contactoEmisor->contact_id;
            $method->account_id = $contactoEmisor->account_id;
            $method->asset_transfer_type = $assetConsult['data']['attributes']['asset-transfer-types'][0];
            $method->asset_id = $crypto->asset_id;
            $method->wallet_address = $request->wallet;
            $method->transfer_direction = 'outgoing';
            $method->save();

            $disbursement = new prime_trust_asset_disbursement_trasaction();
            //Como inicialmente no tengo forma de poder buscar el id, usare el id de la tabla para hacer la relacion
            $disbursement->tranfer_method_id = $method->id;
            $disbursement->amount = $request->amount;
            $disbursement->contact_id = $contactoEmisor->contact_id;
            $disbursement->account_id = $contactoEmisor->account_id;
            $disbursement->asset_transfer_type = $crypto->name;
            $disbursement->asset_id = $crypto->asset_id;
            $disbursement->hot = $request->wallet_type == 'hot' ? true : false;
            $disbursement->status = 'confirmacion';
            $disbursement->save();

            $trx_quotes = new prime_trust_assets_trasactions();
            $trx_quotes->trx_quotes_type = 3;
            $trx_quotes->trx_quotes_id = $disbursement->id;
            $trx_quotes->trx_quotes_contact = $disbursement->contact_id;
            $trx_quotes->trx_quotes_amount = $disbursement->amount;
            $trx_quotes->trx_quotes_w_a = $request->wallet;
            $trx_quotes->trx_quotes_asset_type = $crypto->asset_type;
            $trx_quotes->trx_quotes_status = $disbursement->status;
            $trx_quotes->save();

            $this->crear_auditoria($trx_quotes->trx_quotes_id, 'Creacion de Transferencia Cripto EXTERNA', 'CRIPTO');

            return response()->json(['ok' => true]);
        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }
    }

    public function editAssetTranferView($id_trx){
        try{
            $trx= prime_trust_assets_trasactions::select('trx_quotes_status','trx_quotes_id','trx_quotes_type')->find($id_trx);

            if (!isset($trx))
                throw new \Exception('Referencia a la transacción no encontrada');
            if ($trx->trx_quotes_status == 'confirmacion'){
                $trasaction = '';
                $contactEmisor = '';
                $contactReceptor = '';
                $methodTrx ='';
                $title = 'Editar Transacción';
//                La transacción de tipo 2 es interna y tipo 3 es externa
                switch ($trx->trx_quotes_type){
                    case '2':
                    case 2:
                        $trasaction = prime_trust_asset_internal_trasaction::find($trx->trx_quotes_id);

                        if (!isset($trasaction))
                            throw new \Exception('Transacción no encontrada');

                        $contactEmisor = prime_trust_contacts::where('account_id',$trasaction->acount_id_emisor)->first();

                        $contactReceptor = prime_trust_contacts::where('account_id',$trasaction->acount_id_receptor)->first();

                        if(!isset($contactEmisor) || !isset($contactReceptor)){
                            throw new \Exception('Usuario de Prime Trust no encontrados');
                        }

                        $view = 'mods.PrimeTrust.assets.internal';
                        break;
                    case '3':
                    case 3:
                        $trasaction = prime_trust_asset_disbursement_trasaction::find($trx->trx_quotes_id);

                        if (!isset($trasaction))
                            throw new \Exception('Transacción no encontrada');

                        $methodTrx = prime_trust_crypto_tranfer_method::find($trasaction->tranfer_method_id);

                        if (!isset($methodTrx))
                            throw new \Exception('Transacción no encontrada');

                        $contactEmisor = prime_trust_contacts::where('contact_id',$trasaction->contact_id)->first();

                        if(!isset($contactEmisor)){
                            throw new \Exception('Usuario de Prime Trust no encontrados');
                        }

                        $contactReceptor = '';

                        $view = 'mods.PrimeTrust.assets.external';
                        break;
                    default:
                        throw new \Exception('Tipo de transacción desconocida');
                }

                $method = 'edit';
                $route = 'Prime_trust.editAssetTranfer.store';

                $cryptos = prime_trust_crypto_assets::where('status', 1)->get();

                $cryptoFormated = [];

                foreach ($cryptos as $cripto) {
                    $cryptoFormated[$cripto->formated_name] = $cripto->asset_id;
                }

                $cryptos = $cryptoFormated;

                return view($view,compact('title','id_trx','trasaction','method','route','contactEmisor','contactReceptor','cryptos','methodTrx'));
            }else{
                throw new \Exception('La transacción ya fue ejecutada');
            }
        }catch (\Exception $e){
            $message = $e->getMessage();
            return view('mods.PrimeTrust.errorModal',compact('message'));
        }
    }

    public function editAssetTranferStore(Request $request){
        try{
            $trx= prime_trust_assets_trasactions::find($request->id_trx);

            if (!isset($trx))
                throw new \Exception('Referencia a la transacción no encontrada');

            $crypto = prime_trust_crypto_assets::where('asset_id',$request->asset)->where('status', 1)->first();

            if ($trx->trx_quotes_status == 'confirmacion'){
                switch ($trx->trx_quotes_type){
                    case '2':
                        $trasaction = prime_trust_asset_internal_trasaction::find($trx->trx_quotes_id);

                        if (!isset($trasaction))
                            throw new \Exception('Transacción no encontrada');

                        $trasaction->amount = $request->amount;
                        $trasaction->hot = $request->wallet_type == 'hot' ? 1 : 0;
                        $trasaction->asset_id = $request->asset;
                        $trasaction->save();
                        break;
                    case '3':
                        $trasaction = prime_trust_asset_disbursement_trasaction::find($trx->trx_quotes_id);

                        if (!isset($trasaction))
                            throw new \Exception('Transacción no encontrada');

                        $methodTrx = prime_trust_crypto_tranfer_method::find($trasaction->tranfer_method_id);

                        if (!isset($methodTrx))
                            throw new \Exception('Transacción no encontrada');

                        $trasaction->amount = $request->amount;
                        $trasaction->asset_transfer_type = $crypto->asset_type;
                        $trasaction->asset_id = $crypto->asset_id;
                        $trasaction->hot = $request->wallet_type == 'hot' ? 1 : 0;
                        $trasaction->save();

                        $methodTrx->label = $request->label;
                        $methodTrx->asset_transfer_type = $crypto->name;
                        $methodTrx->asset_id = $crypto->asset_id;
                        $methodTrx->wallet_address = $request->wallet;
                        $methodTrx->save();

                        $trx->trx_quotes_w_a = $request->wallet;
                        break;
                }

                $trx->trx_quotes_amount = $request->monto ?? $request->amount;
                $trx->trx_quotes_asset_type = $crypto->asset_type;
                $trx->save();

                $this->crear_auditoria($request->id_trx, 'Edicion de Transferencia de Cripto', 'CRIPTO');

                return response()->json(['ok' => true]);
            }else{
                throw new \Exception('La transacción ya fue ejecutada');
            }
        }catch (\Exception $e){
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }
    }


    public function assetIndex()
    {
        $title = 'Tranferencias de Assets';
        $privileges = $this->privileges;
        return view('mods.PrimeTrust.assets.index', compact('title', 'privileges'));
    }

    public function quotes_tranferences_records(Request $request)
    {

        try {
            $model = prime_trust_assets_trasactions::select('prime_trust_assets_trasactions.id',
                'prime_trust_assets_trasactions.created_at',
            'prime_trust_assets_trasactions.trx_quotes_type',
            'prime_trust_assets_trasactions.trx_quotes_asset_type',
            'prime_trust_assets_trasactions.trx_quotes_contact',
            'prime_trust_assets_trasactions.trx_quotes_amount',
            'prime_trust_assets_trasactions.trx_quotes_status')
                ->whereIn('prime_trust_assets_trasactions.trx_quotes_type', [1,2,3])->with(['contacto'=>function($query){
                    $query->select('id','name','contact_id');
                }]);

            if ($request->d != null) {
                $desde = Carbon::createFromFormat("d.m.Y", $request->d);
                $model->where('prime_trust_assets_trasactions.created_at', '>=', $desde->format('Y-m-d 00:00:00'));
                $model->where('prime_trust_assets_trasactions.created_at', '<=', $desde->format('Y-m-d 23:59:59'));
            }

            return Datatables::of($model)->make();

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
     * Funcion creada para obtener el saldo del typo de cuenta del usuario
     * @type: Cash y Crypto son los valores aceptables
     */
    public static function balanceFromAccount($contact, $type)
    {
        try {

            if ($type != 'cash' && $type != 'crypto') {
                throw new \Exception('Balance not available');
            }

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

            $url = $type == 'cash' ? $response['data']['relationships']['account-cash-totals']['links']['related'] : $response['data']['relationships']['account-asset-totals']['links']['related'];

            //Busqueda del total de fondos
            $response2 = Utils::curl($url, 'GET', null, []);

            if (!isset($response2['data'])) {
                if (isset($response2['errors']))
                    throw new \Exception($response2['errors'][0]['detail']);
                else {
                    throw new \Exception($response2['message']);
                }
            }

            if ($type == 'crypto')
                $assets = prime_trust_crypto_assets::where('status', 1)->get();

            $saldo = [];
            if (count($response2['data']) > 0) {
                foreach ($response2['data'] as $cuenta) {
                    if ($type == 'crypto') {
                        foreach ($assets as $asset) {
                            if ($asset->name == $cuenta['attributes']['name']) {
                                $saldo[] = ['moneda' => $asset->asset_type, 'monto' => $cuenta['attributes']['disbursable'], 'cold' => $cuenta['attributes']['disbursable-cold'], 'hot' => $cuenta['attributes']['disbursable-hot']];
                                break;
                            }
                        }
                    } else {
                        $saldo[] = ['moneda' => $cuenta['attributes']['currency-type'], 'monto' => $cuenta['attributes']['disbursable']];
                    }
                }
            }
            return $saldo;

        } catch (\Exception $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    public function audit_index()
    {

        try {
            $user = Auth::user();
            $title = 'Auditoria Prime Trust';

            return view('mods.PrimeTrust.auditoria.index', compact('title'));
        } catch (\Exception $e) {

            return response()->json(['ok' => false, 'message' => $e->getMessage()]);

        }

    }

    public function show()
    {

        try {

        } catch (\Exception $e) {

            return response()->json(['ok' => false, 'message' => $e->getMessage()]);

        }

    }

    public function records_audit(Request $request)
    {

        try {

            $model = prime_trust_audit::select('*');


            if ($request->d != null) {
                $desde = Carbon::createFromFormat("d.m.Y", $request->d);
                $model->where('prime_trust_audit.created_at', '>=', $desde->format('Y-m-d') . ' 00:00:00');
                $model->where('prime_trust_audit.created_at', '<=', $desde->format('Y-m-d') . ' 23:59:59');
            }

            return Datatables::of($model)->make();


        } catch (\Exception $e) {

            return response()->json(['ok' => false, 'message' => $e->getMessage()]);

        }

    }

    public function ejecutar_tranfer_view($id_trx, $user_id)
    {

        try {
            $user = prime_trust_contacts::where('id', $user_id)->first();

            $referencia = prime_trust_cash_trasaction::where('id', $id_trx)->first();


            if ($referencia->trx_type == 3) {
                $transfer = prime_trust_external_trasaction::where('id', $referencia->trx_id)->first();

                $beneficiario = prime_trust_contacts::where('account_id', $transfer->to_account_id)->first();

                return view('mods.PrimeTrust.transfer.frmEjecutarExternas', compact('referencia', 'transfer', 'user', 'beneficiario'));
            } else {
                $transfer = prime_trust_cash_internal_trasaction::where('id', $referencia->trx_id)->first();
                $beneficiario = prime_trust_contacts::where('account_id', $transfer->to_account_id)->first();

                return view('mods.PrimeTrust.transfer.frmEjecutar', compact('referencia', 'transfer', 'user', 'beneficiario'));

            }


        } catch (\Exception $e) {

            return response()->json(['ok' => false, 'message' => $e->getMessage()]);

        }

    }

    public function ejecutar_tranfer(Request $request)
    {
        try {
            $transfer = prime_trust_cash_trasaction::find($request->tran_id);

            if ($transfer->trx_status != 'confirmacion') {

                return response()->json(['ok' => false, 'message' => 'La Transferencia ya ha sido ejecutada']);

            } else if ($transfer->trx_status == 'DENEGADO') {

                return response()->json(['ok' => false, 'message' => 'La Transferencia Fue negada y no se puede ejecutar ']);

            } else {

                if ($transfer->trx_type == 3) {
                    $resultado = $this->ejecutarExternaWire($request->tran_id);
                } else {
                    $resultado = $this->ejecutarInterna($request->tran_id);
                }
            }

            return $resultado;
        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }

    }


    public function denegar_tranfer_view($id_trx, $user_id)
    {
        try {
            $user = prime_trust_contacts::where('id', $user_id)->first();
            $referencia = prime_trust_cash_trasaction::where('id', $id_trx)->first();


            if ($referencia->trx_type == 3) {
                $transfer = prime_trust_external_trasaction::where('id', $referencia->trx_id)->first();
                $beneficiario = prime_trust_contacts::where('account_id', $transfer->to_account_id)->first();

            } else {
                $transfer = prime_trust_cash_internal_trasaction::where('id', $referencia->trx_id)->first();
                $beneficiario = prime_trust_contacts::where('account_id', $transfer->to_account_id)->first();

            }


            return view('mods.PrimeTrust.transfer.frmDenegar', compact('referencia', 'transfer', 'user', 'beneficiario'));

        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }

    }

    public function denegar_tranfert(Request $request)
    {
        try {
            $transfer = prime_trust_cash_trasaction::find($request->tran_id);

            if ($transfer->trx_status == 'DENEGADO') {

                return response()->json(['ok' => false, 'message' => 'El asset ya esta denegado']);
            } else if ($transfer->trx_status == 'pending' || $transfer->trx_status == 'settled') {

                return response()->json(['ok' => false, 'message' => 'La transferencia ya fue ejecutada y no puede ser denegada']);

            } else {
                if ($transfer->trx_type == 2)
                    $trx = prime_trust_cash_internal_trasaction::find($transfer->trx_id);
                else{
                    $trx = prime_trust_external_trasaction::find($transfer->trx_id);
                }

                $trx->status = 'DENEGADO';
                $trx->save();
                $transfer->trx_status = 'DENEGADO';
                $transfer->save();


            }

            $this->crear_auditoria($request->tran_id, 'DENEGACION DE TRANSFERENCIA', 'FIAT');
            return response()->json(['ok' => true]);

        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }

    }

    public function ejecutar_asset_view($id_trx, $user_id)
    {

        try {
            $user = prime_trust_contacts::where('id', $user_id)->first();
            $referencia = prime_trust_assets_trasactions::where('id', $id_trx)->first();


            if ($referencia->trx_quotes_type == 3) {
                $transfer = prime_trust_asset_disbursement_trasaction::where('id', $referencia->trx_quotes_id)->first();

                $beneficiario = prime_trust_contacts::where('account_id', $transfer->to_account_id)->first();

                return view('mods.PrimeTrust.assets.frmEjecutarExternas', compact('referencia', 'transfer', 'user', 'beneficiario'));
            } else {
                $transfer = prime_trust_asset_internal_trasaction::where('id', $referencia->trx_quotes_id)->first();
                $beneficiario = prime_trust_contacts::where('account_id', $transfer->to_account_id)->first();

                return view('mods.PrimeTrust.assets.frmEjecutar', compact('referencia', 'transfer', 'user', 'beneficiario'));

            }


        } catch (\Exception $e) {

            return response()->json(['ok' => false, 'message' => $e->getMessage()]);

        }

    }

    public function ejecutar_asset(Request $request)
    {
        try {
            $transfer = prime_trust_assets_trasactions::find($request->tran_id);

            if ($transfer->trx_quotes_status != 'confirmacion') {

                return response()->json(['ok' => false, 'message' => 'El asset fue negado y no se puede ejecutar']);
            } else if ($transfer->trx_quotes_status == 'DENEGADO') {

                return response()->json(['ok' => false, 'message' => 'El asset ya ha sido Denegado']);

            } else {

                if ($transfer->trx_quotes_type == 3) {
                    $resultado = $this->ejecutarAssetExterna($request->tran_id);
                } else {
                    $resultado = $this->ejecutarInternaAssets($request->tran_id);
                }
            }



            return $resultado;
        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }

    }

    public function denegar_asset_view($id_trx, $user_id)
    {
        try {
            $user = prime_trust_contacts::where('id', $user_id)->first();
            $referencia = prime_trust_assets_trasactions::where('id', $id_trx)->first();


            if ($referencia->trx_quotes_type == 3) {
                $transfer = prime_trust_asset_disbursement_trasaction::where('id', $referencia->trx_quotes_id)->first();

                $beneficiario = prime_trust_contacts::where('account_id', $transfer->to_account_id)->first();
            } else {
                $transfer = prime_trust_asset_internal_trasaction::where('id', $referencia->trx_quotes_id)->first();
                $beneficiario = prime_trust_contacts::where('account_id', $transfer->to_account_id)->first();
            }

            return view('mods.PrimeTrust.assets.frmDenegar', compact('referencia', 'transfer', 'user', 'beneficiario'));

        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }

    }

    public function denegar_asset(Request $request)
    {
        try {
            $transfer = prime_trust_assets_trasactions::find($request->tran_id);

            if ($transfer->trx_quotes_status == 'DENEGADO') {

                return response()->json(['ok' => false, 'message' => 'El asset ya esta denegado']);

            } else if ($transfer->trx_quotes_status == 'pending' || $transfer->trx_quotes_status == 'settled' || $transfer->trx_quotes_status == 'executed_pending_settlement') {

                return response()->json(['ok' => false, 'message' => 'El asset ya fue ejecutado y no puede ser denegado']);

            } else {
                if ($transfer->trx_quotes_type == 2)
                    $trx = prime_trust_asset_internal_trasaction::find($transfer->trx_quotes_id);
                else{
                    $trx = prime_trust_asset_disbursement_trasaction::find($transfer->trx_quotes_id);
                }

                $trx->status = 'DENEGADO';
                $trx->save();

                $transfer->trx_quotes_status = 'DENEGADO';
                $transfer->save();

            }

            $this->crear_auditoria($request->tran_id, 'DENEGACION DE CRIPTO ASSET', 'CRIPTO');

            return response()->json(['ok' => true]);

        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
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


    private function ejecutarInterna($id_trx)
    {
        try {
            //La referencia es la transaccion en la tabla general
            $referencia = prime_trust_cash_trasaction::find($id_trx);

            if (!isset($referencia))
                throw new \Exception('No se encontró la referencia');

            //La interna es la transaccion en la tabla de internas
            $interna = prime_trust_cash_internal_trasaction::find($referencia->trx_id);

            if (!isset($referencia))
                throw new \Exception('No se encontró la transaccion interna');


            $url = '/v2/account-cash-transfers?include=from-account-cash-totals,to-account-cash-totals';

            $body['type'] = "account-cash-transfers";

            $attributes = [];
            $attributes['amount'] = $interna->amount;
            $attributes['reference'] = $interna->reference;
            $attributes['from-account-id'] = $interna->from_account_id;
            $attributes['to-account-id'] = $interna->to_account_id;

            $body['attributes'] = $attributes;

            $data['data'] = $body;

            $header['Content-Type'] = 'application/json';

            $response = Utils::curl($url, 'POST', json_encode($data), $header);
            if (!isset($response['data'])) {
                if (isset($response['errors']))
                    throw new \Exception($response['errors'][0]['detail']);
                else {
                    throw new \Exception($response['message']);
                }
            }

            $interna->cash_tranfer_id = $response['data']['id'];
            $interna->status = $response['data']['attributes']['status'];
            $interna->amount = $response['data']['attributes']['amount'];
            $interna->currency = $response['data']['attributes']['currency-type'];
            $interna->save();

            $referencia->trx_amount = $response['data']['attributes']['amount'];
            $referencia->trx_currency = $response['data']['attributes']['currency-type'];
            $referencia->trx_status = $response['data']['attributes']['status'];
            $referencia->save();


            $this->crear_auditoria($referencia->id, 'EJECUCION DE TRANSFERENCIA', 'FIAT');


            return response()->json(['ok' => true]);

        } catch (\Exception $e) {
            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre.' '. $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);

        }
    }

    private function ejecutarExternaWire($id_trx)
    {
        try {
            //La referencia es la transaccion en la tabla general
            $referencia = prime_trust_cash_trasaction::find($id_trx);

            if (!isset($referencia))
                throw new \Exception('No se encontró la referencia');

            //La interna es la transaccion en la tabla de internas
            $externa = prime_trust_external_trasaction::find($referencia->trx_id);

            if (!isset($externa))
                throw new \Exception('No se encontró la transaccion externa');

            $contact = prime_trust_contacts::where('contact_id', $externa->contact_id)->first();

            if (!isset($contact))
                throw new \Exception('No se encontró el contacto');


            //Comprobación de que siga teniendo el saldo disponible
            $saldoPrime = $this->balanceFromAccount($contact, 'cash');

            $usd = [];
            foreach ($saldoPrime as $saldo) {

                if ($saldo['moneda'] == 'USD') {
                    $usd = [
                        'monto' => $saldo['monto'],
                        'moneda' => $saldo['moneda'],
                    ];
                    break;
                }
            }

            //Busco la comisión de prime trust
            $comisionPT = 0;

            switch ($externa->type){
                case 'ach':
                    $comPT = sys_parametros::select('valor','tipo')->where('nombre','PT-ACH')->first();
                    break;
                case 'wire':
                    $comPT = sys_parametros::select('valor','tipo')->where('nombre','PT-Wire')->first();
                    break;
                case 'wire_international':
                    $comPT = sys_parametros::select('valor','tipo')->where('nombre','PT-Wire-Int')->first();
                    break;
            }

            if ($comPT->tipo == 'porcentaje'){
                $comisionPT += $externa->amount*(floatval($comPT->valor)/100);
            }else{
                $comisionPT += floatval($comPT->valor);
            }

            if (!isset($comPT))
                throw new \Exception('No se encontro la comisión de Prime Trust');



//            $montoTotal = $externa->amount + $externa->comision + $comisionPT;
            $montoTotal = $externa->amount;

            if ($usd['monto'] >= $montoTotal) {


                if ($externa->type == 'ach') {
                    //Creacion del metodo de la transferencia
                    $body['type'] = "funds-transfer-methods";

                    //Campos obligatorios
                    $attributes['funds-transfer-type'] = 'ach';
                    $attributes['contact-id'] = $externa->contact_id;
                    $attributes['routing-number'] = $externa->routing_number;
                    $attributes['bank-account-name'] = $externa->bank_account_name;
                    $attributes['bank-account-number'] = $externa->bank_account_number;
                    $attributes['ach-check-type'] = $externa->ach_check_type;
                    $attributes['bank-account-type'] = $externa->bank_account_type;

                    $body['attributes'] = $attributes;

                    $data['data'] = $body;

                    $header['Content-Type'] = 'application/json';

                    $response1 = Utils::curl('/v2/funds-transfer-methods', 'POST', json_encode($data), $header);

                    if (!isset($response1['data'])) {
                        if (isset($response1['errors']))
                            throw new \Exception($response1['errors'][0]['detail']);
                        else {
                            throw new \Exception($response1['message']);
                        }
                    }


                    //Segunda api para concretar la transferencia
                    $body = [];
                    $body['type'] = "disbursements";

                    $attributes = [];
                    $attributes['account-id'] = $contact->account_id;
                    $attributes['amount'] = $externa->amount;
                    $attributes['funds-transfer-method-id'] = $response1['data']['id'];

                    if (isset($externa->reference)) {
                        $attributes['reference'] = $externa->reference;
                    }

                    $body['attributes'] = $attributes;

                    $data = [];
                    $data['data'] = $body;

                    $header['Content-Type'] = 'application/json';

                    $response2 = Utils::curl('/v2/disbursements?include=funds-transfer,disbursement-authorization', 'POST', json_encode($data), $header);

                    if (!isset($response2['data'])) {
                        if (isset($response2['errors']))
                            throw new \Exception($response2['errors'][0]['detail']);
                        else {
                            throw new \Exception($response2['message']);
                        }
                    }

                    $externa->funds_tranfer_id = $response1['data']['id'];
                    $externa->status = $response2['data']['attributes']['status'];
                    $externa->disbursements_id = $response2['data']['id'];
                    $externa->funds_tranfer_outgoing_id = $response2['included'][0]['id'];
                    $externa->authorization_id = $response2['included'][1]['id'];
                    $externa->authorization_status = 'pending';
                    $externa->save();


                    $referencia->trx_status = $externa->status;
                    $referencia->save();

                } else {
                    //Creacion del metodo de la transferencia
                    $body['type'] = "funds-transfer-methods";

                    $attributes['contact-id'] = $externa->contact_id;
                    $attributes['bank-account-name'] = $externa->bank_account_name;
                    $attributes['beneficiary-address'] = json_decode($externa->benef_address);
                    $attributes['funds-transfer-type'] = $externa->type;
                    $attributes['bank-account-number'] = $externa->bank_account_number;

                    if (isset($externa->futher_benef_name))
                        $attributes['further-credit-account-name'] = $externa->futher_benef_name;
                    if (isset($externa->futher_benef_account))
                        $attributes['further-credit-account-number'] = $externa->futher_benef_account;

                    //Pregunto si es wire normal, entonces es aba, en caso contrario es internacional, asi que se cambia por swift code
                    $attributes[$externa->type == 'wire' ? 'routing-number' : 'swift-code'] = $externa->routing_number;

                    if ($externa->type == 'wire_international') {
                        $attributes['bank-name'] = $externa->bank_name;
                        if (isset($externa->iban))
                            $attributes['iban'] = $externa->iban;

                        if (isset($externa->bank_address)) {
                            $attributes['bank-address'] = json_decode($externa->bank_address);
                        }

                        //Si todos los campos de intermediario estan llenos, entonces procedo a enviar la informacion, en caso de que alguno este lleno, pero no todos los requerido, levando exepcion de intermediario
                        if ($externa->intermediary_bank_name && $externa->intermediary_bank_account && $externa->intermediary_bank_routing) {
                            $attributes['intermediary-bank-name'] = $externa->intermediary_bank_name;
                            if( $externa->intermediary_bank_account)
                                $attributes['intermediary-bank-account-number'] = $externa->intermediary_bank_account;

                            if($externa->intermediary_bank_address)
                                $attributes['intermediary-bank-address'] = json_decode($externa->intermediary_bank_address);

                            if ($externa->intermediary_bank_reference)
                                $attributes['intermediary-bank-reference'] = $externa->intermediary_bank_reference;

                            //El banco intermediario puede tener swift o aba, asi que uso una expresion regular para saber que enviar
                            $attributes[preg_match("/^[0-9]+$/", $externa->intermediary_bank_routing) ? 'intermediary-bank-routing-number' : 'intermediary-bank-swift-code'] = $externa->intermediary_bank_routing;
                        }
                    }

                    $body['attributes'] = $attributes;

                    $data['data'] = $body;


                    $header['Content-Type'] = 'application/json';

                    $response1 = Utils::curl('/v2/funds-transfer-methods', 'POST', json_encode($data), $header);

                    if (!isset($response1['data'])) {
                        if (isset($response1['errors']))
                            throw new \Exception($response1['errors'][0]['detail']);
                        else {
                            throw new \Exception($response1['message']);
                        }
                    }


                    $externa->funds_tranfer_id = $response1['data']['id'];
                    $externa->status = 'Creacion de método';
                    $externa->save();

                    //Segunda api para concretar la transferencia


                    $body['type'] = "disbursements";

                    $attributes = [];
                    $attributes['account-id'] = $contact->account_id;
                    $attributes['amount'] = $externa->amount;
                    $attributes['funds-transfer-method-id'] = $externa->funds_tranfer_id;

                    if (isset($externa->reference)) {
                        $attributes['reference'] = $externa->reference;
                    }

                    $body['attributes'] = $attributes;

                    $data['data'] = $body;

                    $header['Content-Type'] = 'application/json';

                    $response2 = Utils::curl('/v2/disbursements?include=funds-transfer,disbursement-authorization', 'POST', json_encode($data), $header);

                    if (!isset($response2['data'])) {
                        if (isset($response2['errors']))
                            throw new \Exception($response2['errors'][0]['detail']);
                        else {
                            throw new \Exception($response2['message']);
                        }
                    }

                    $externa->funds_tranfer_id = $response1['data']['id'];
                    $externa->status = $response2['data']['attributes']['status'];
                    $externa->disbursements_id = $response2['data']['id'];
                    $externa->funds_tranfer_outgoing_id = $response2['included'][0]['id'];
                    $externa->authorization_id = $response2['included'][1]['id'];
                    $externa->authorization_status = 'pending';
                    $externa->save();

                    $referencia->trx_status = $externa->status;
                    $referencia->save();

                }
                $this->crear_auditoria($referencia->id, 'EJECUCION DE TRANSFERENCIA', 'FIAT');
//
//                $cobroCom = Utils::cobrarComisionPrimeTrust($contact,$externa,$referencia->id);
//
//                if ($cobroCom['ok'] == false)
//                    throw new \Exception($cobroCom['message']);

                return response()->json(['ok' => true]);
            }else{
                throw new \Exception('Saldo insuficiente para llevar a cabo la operación');
            }

        } catch (\Exception $e) {
            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre.' '. $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();

            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }
    }

    private function ejecutarInternaAssets($id_trx)
    {
        try {

            $referencia = prime_trust_assets_trasactions::find($id_trx);

            if (!isset($referencia))
                throw new \Exception('Referencia no encontrada');

            $interna = prime_trust_asset_internal_trasaction::where('id', $referencia->trx_quotes_id)->first();

            if (!isset($interna))
                throw new \Exception('Transacción interna no encontrada');

            $body['type'] = "internal-asset-transfers";

            $attributes['unit-count'] = $interna->amount;
            $attributes['asset-id'] = $interna->asset_id;
            $attributes['from-account-id'] = $interna->acount_id_emisor;
            $attributes['to-account-id'] = $interna->acount_id_receptor;
            $attributes['hot-transfer'] = $interna->hot ? true : false;

            if ($interna->reference) {
                $attributes['reference'] = $interna->reference;
            }

            $body['attributes'] = $attributes;

            $data['data'] = $body;

            $header['Content-Type'] = 'application/json';

            $response = Utils::curl('/v2/internal-asset-transfers', 'POST', json_encode($data), $header);

            if (!isset($response['data'])) {
                if (isset($response['errors']))
                    throw new \Exception($response['errors'][0]['detail']);
                else {
                    throw new \Exception($response['message']);
                }
            }

            $interna->internal_asset_id = $response['data']['id'];
            $interna->status = $response['data']['attributes']['status'];
            $interna->save();

            $referencia->trx_quotes_status = $response['data']['attributes']['status'];
            $referencia->save();

            $this->crear_auditoria($referencia->id, 'EJECUCION DE TRANSFERENCIA', 'CRIPTO');


            return response()->json(['ok' => true]);

        } catch (\Exception $e) {
            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre.' '. $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }
    }

    private function ejecutarAssetExterna($id_trx)
    {
        try {
            $referencia = prime_trust_assets_trasactions::find($id_trx);

            if (!isset($referencia))
                throw new \Exception('Referencia no encontrada');

            $externa = prime_trust_asset_disbursement_trasaction::where('id', $referencia->trx_quotes_id)->first();

            if (!isset($externa))
                throw new \Exception('Transacción externa no encontrada');

            $method = prime_trust_crypto_tranfer_method::find(intval($externa->tranfer_method_id));

            if (!isset($method))
                throw new \Exception('Metodo especificado no encontrada');

            $body['type'] = "asset-transfer-methods";

            $attributes['label'] = $method->label;
            $attributes['asset-id'] = $method->asset_id;
            $attributes['contact-id'] = $method->contact_id;
            $attributes['account-id'] = $method->account_id;
            $attributes['wallet-address'] = $method->wallet_address;
            $attributes['transfer-direction'] = "outgoing";
            $attributes['single-use'] = false;
            $attributes['asset-transfer-type'] = $method->asset_transfer_type;

            $body['attributes'] = $attributes;

            $data['data'] = $body;

            $header['Content-Type'] = 'application/json';

            $response = Utils::curl('/v2/asset-transfer-methods', 'POST', json_encode($data), $header);

            if (!isset($response['data'])) {
                if (isset($response['errors']))
                    throw new \Exception($response['errors'][0]['detail']);
                else {
                    throw new \Exception($response['message']);
                }
            }

            $method->tranfer_method_id = $response['data']['id'];
            $method->save();


            $body['type'] = "asset-disbursements";

            $attributes['asset-id'] = $externa->asset_id;
            $attributes['asset-transfer']['asset-transfer-method-id'] = $method->tranfer_method_id;
            $attributes['unit-count'] = $externa->amount;
            $attributes['account-id'] = $externa->account_id;
            $attributes['hot-transfer'] = $externa->hot ? true : false;
            $attributes['contact-id'] = $externa->contact_id;

            $body['attributes'] = $attributes;

            $data['data'] = $body;

            $header['Content-Type'] = 'application/json';

            $response = Utils::curl('/v2/asset-disbursements?include=asset-transfer', 'POST', json_encode($data), $header);

            if (!isset($response['data'])) {
                if (isset($response['errors']))
                    throw new \Exception($response['errors'][0]['detail']);
                else {
                    throw new \Exception($response['message']);
                }
            }

            $externa->disbursement_id = $response['data']['id'];
            $externa->tranfer_method_id = $method->tranfer_method_id;
            $externa->asset_transfer_id = $response['data']['relationships']['asset-transfer']['data']['id'];
            $externa->status = $response['included'][0]['attributes']['status'];
            $externa->save();

            $referencia->trx_quotes_status = $externa->status;
            $referencia->save();

            $this->crear_auditoria($referencia->id, 'EJECUCION DE TRANSFERENCIA', 'CRIPTO');

            return response()->json(['ok' => true]);
        } catch (\Exception $e) {
            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre.' '. $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }
    }


    public function ver_tranfer(fpdf $fpdf, $id, $user)
    {
        try {

            $user = prime_trust_contacts::where('id', $user)->first();

            $referencia = prime_trust_cash_trasaction::where('id', $id)->first();
            $countries = Tpaises::all();


            $font = 'Arial';
            $h = 4;
            $h1 = 6;
            $font_sm = 8;
            $font_bg = 14;

            $fpdf->AddPage();
            $fpdf->SetAutoPageBreak(false);
            $fpdf->SetMargins(12, 12);

            $fpdf->Image(public_path('img/mail/mail_tope_compass.jpg'), 5, 0, 200);
//            $fpdf->Image(public_path('img/logo.png'), 5, 10, 100);
            $fpdf->Image(public_path('img/mail/compasslinea03.png'), 5, 285, 200, 4);

            $fpdf->SetFont($font, 'B', 8);
            $fpdf->setY(10);
            $fpdf->Cell(0, 10, Carbon::now()->format('d-m-Y h:i a'), 0, 0, 'R');

            $fpdf->setY(65);
            $fpdf->SetFillColor(8, 54, 103);
            $fpdf->SetTextColor(255, 255, 255);

            $fpdf->SetFont($font, 'B', 15);
            $fpdf->Cell(0, 7, 'Transferencia Prime Trust', 0, 0, 'C', 1);


            if ($referencia->trx_type == 2) {
                $transferencia = prime_trust_cash_internal_trasaction::where('id', $referencia->trx_id)->first();

                $user1 = prime_trust_contacts::where('account_id', $transferencia->from_account_id)->first();
                $user2 = prime_trust_contacts::where('account_id', $transferencia->to_account_id)->first();

                $fpdf->setY(80);
                $fpdf->SetTextColor(0, 0, 0);


                $fpdf->SetFont($font, 'B', 8);
                $fpdf->Cell(50, 5, strtoupper('Tipo de Transferencia: '), 0, 0, 'L');
                $fpdf->SetFont($font, '', 8);
                $fpdf->Cell(0, 5, strtoupper('Interna'), 0, 0, 'L');
                $fpdf->ln();

                $fpdf->SetFont($font, 'B', 8);
                $fpdf->Cell(50, 5, strtoupper('Numero de Transferencia:'), 0, 0, 'L');
                $fpdf->SetFont($font, '', 8);
                $fpdf->Cell(0, 5, isset($referencia)?strtoupper('PTA' . $referencia->id):'', 0, 0, 'L');
                $fpdf->ln();

                $fpdf->SetFont($font, 'B', 8);
                $fpdf->Cell(50, 5, strtoupper('Nombre Cliente: '), 0, 0, 'L');
                $fpdf->SetFont($font, '', 8);
                $fpdf->Cell(0, 5, isset($user1->name)?strtoupper($user1->name):'', 0, 0, 'L');
                $fpdf->ln();


                $fpdf->SetFont($font, 'B', 8);
                $fpdf->Cell(50, 5, strtoupper('Cuenta de Cliente:'), 0, 0, 'L');
                $fpdf->SetFont($font, '', 8);
                $fpdf->Cell(0, 5, isset($user1)?strtoupper($user1->account_number):'', 0, 0, 'L');
                $fpdf->ln();

                $fpdf->SetFont($font, 'B', 8);
                $fpdf->Cell(50, 5, strtoupper('Monto:'), 0, 0, 'L');
                $fpdf->SetFont($font, '', 8);
                $fpdf->Cell(0, 5,isset($transferencia->amount)?number_format($transferencia->amount, 2):'', 0, 0, 'L');
                $fpdf->ln();

                $fpdf->SetFont($font, 'B', 8);
                $fpdf->Cell(50, 5, strtoupper('Moneda:'), 0, 0, 'L');
                $fpdf->SetFont($font, '', 8);
                $fpdf->Cell(0, 5, isset($transferencia->currency)?strtoupper($transferencia->currency):'', 0, 0, 'L');
                $fpdf->ln();

                $fpdf->SetFont($font, 'B', 8);
                $fpdf->Cell(50, 5, strtoupper('Estatus:'), 0, 0, 'L');
                $fpdf->SetFont($font, '', 8);
                if ($transferencia->status == 'confirmacion')
                    $fpdf->Cell(0, 5, strtoupper('confirmacion'), 0, 0, 'L');

                if ($transferencia->status == 'settled')
                    $fpdf->Cell(0, 5, strtoupper('Establecida'), 0, 0, 'L');

                if ($transferencia->status == 'reversed')
                    $fpdf->Cell(0, 5, strtoupper('REVERSADA'), 0, 0, 'L');

                if ($transferencia->status == 'cancelled')
                    $fpdf->Cell(0, 5, strtoupper('Cacelada'), 0, 0, 'L');

                if ($transferencia->status == 'pending')
                    $fpdf->Cell(0, 5, strtoupper('Pendiente'), 0, 0, 'L');

                if ($transferencia->status == 'DENEGADO')
                    $fpdf->Cell(0, 5, strtoupper('Denegada'), 0, 0, 'L');
                $fpdf->ln();
                $fpdf->ln();

                $fpdf->SetFont($font, '', $font_bg);
                $fpdf->SetFillColor(8, 54, 103);
                $fpdf->SetTextColor(255, 255, 255);

                $fpdf->Cell(0, 5, utf8_decode("Final Beneficiario"), 0, 1, '', 1);
                $fpdf->ln();
                $fpdf->SetTextColor(0, 0, 0);


                $fpdf->SetFont($font, 'B', 8);
                $fpdf->Cell(50, 5, strtoupper('Nombre del Beneficiario: '), 0, 0, 'L');
                $fpdf->SetFont($font, '', 8);
                $fpdf->Cell(0, 5, isset($user2->name)?strtoupper($user2->name):'', 0, 0, 'L');
                $fpdf->ln();

                $fpdf->SetFont($font, 'B', 8);
                $fpdf->Cell(50, 5, strtoupper('Cuenta de Beneficiario:'), 0, 0, 'L');
                $fpdf->SetFont($font, '', 8);
                $fpdf->Cell(0, 5, isset($user2->account_number)?strtoupper($user2->account_number):'', 0, 0, 'L');
                $fpdf->ln();

                $pais_ben =Tpaises::where('cpais', $user2->address_country)->first();
                $fpdf->SetFont($font, 'B', 8);
                $fpdf->Cell(50, 5, strtoupper('Pais:'), 0, 0, 'L');
                $fpdf->SetFont($font, '', 8);
                $fpdf->Cell(0, 5, strtoupper((isset($pais_ben->descripcion)?$pais_ben->descripcion:'')), 0, 0, 'L');
                $fpdf->ln();

                $fpdf->setY(60);
            }

            if ($referencia->trx_type == 3) {

                $transferencia = prime_trust_external_trasaction::where('id', $referencia->trx_id)->first();

                $user = prime_trust_contacts::where('contact_id', $transferencia->contact_id)->first();

                $fpdf->setY(75);
                $fpdf->SetTextColor(0, 0, 0);


                $fpdf->SetFont($font, 'B', 8);
                $fpdf->Cell(50, 5, strtoupper('Tipo de Transferencia: '), 0, 0, 'L');
                $fpdf->SetFont($font, '', 8);

                if ($transferencia->type == 'wire')
                    $fpdf->Cell(0, 5, strtoupper('Externa WIRE'), 0, 0, 'L');

                if ($transferencia->type == 'wire_international')
                    $fpdf->Cell(0, 5, strtoupper('Externa WIRE INTERNATIONAL'), 0, 0, 'L');

                if ($transferencia->type == 'ach')
                    $fpdf->Cell(0, 5, strtoupper('Externa ACH'), 0, 0, 'L');

                $fpdf->ln();

                $fpdf->SetFont($font, 'B', 8);
                $fpdf->Cell(50, 5, strtoupper('Numero de Transferencia:'), 0, 0, 'L');
                $fpdf->SetFont($font, '', 8);
                $fpdf->Cell(0, 5,isset($referencia)? strtoupper('PTA' . $referencia->id):'', 0, 0, 'L');
                $fpdf->ln();

                /*
                 *
                 * CLIENTE COMPAS BANK PRIME TRUST
                 *
                 * */
                $fpdf->SetFont($font, 'B', 8);
                $fpdf->Cell(50, 5, strtoupper('Nombre Cliente: '), 0, 0, 'L');
                $fpdf->SetFont($font, '', 8);
                $fpdf->Cell(0, 5, isset($user)?strtoupper($user->name):'', 0, 0, 'L');
                $fpdf->ln();


                $fpdf->SetFont($font, 'B', 8);
                $fpdf->Cell(50, 5, strtoupper('Cuenta de Cliente:'), 0, 0, 'L');
                $fpdf->SetFont($font, '', 8);
                $fpdf->Cell(0, 5, isset($user)?strtoupper($user->account_number):'', 0, 0, 'L');
                $fpdf->ln();

                $fpdf->SetFont($font, 'B', 8);
                $fpdf->Cell(50, 5, strtoupper('Monto:'), 0, 0, 'L');
                $fpdf->SetFont($font, '', 8);
                $fpdf->Cell(0, 5,isset($transferencia->amount)?number_format($transferencia->amount, 2):'', 0, 0, 'L');
                $fpdf->ln();

                $fpdf->SetFont($font, 'B', 8);
                $fpdf->Cell(50, 5, strtoupper('Moneda:'), 0, 0, 'L');
                $fpdf->SetFont($font, '', 8);
                $fpdf->Cell(0, 5, isset($transferencia->currency)?strtoupper($transferencia->currency):'', 0, 0, 'L');
                $fpdf->ln();

                $fpdf->SetFont($font, 'B', 8);
                $fpdf->Cell(50, 5, strtoupper('Estatus:'), 0, 0, 'L');
                $fpdf->SetFont($font, '', 8);
                if ($transferencia->status == 'confirmacion')
                    $fpdf->Cell(0, 5, strtoupper('confirmacion'), 0, 0, 'L');

                if ($transferencia->status == 'settled')
                    $fpdf->Cell(0, 5, strtoupper('Establecida'), 0, 0, 'L');

                if ($transferencia->status == 'reversed')
                    $fpdf->Cell(0, 5, strtoupper('REVERSADA'), 0, 0, 'L');

                if ($transferencia->status == 'cancelled')
                    $fpdf->Cell(0, 5, strtoupper('Cancelada'), 0, 0, 'L');

                if ($transferencia->status == 'pending')
                    $fpdf->Cell(0, 5, strtoupper('Pendiente'), 0, 0, 'L');

                if ($transferencia->status == 'DENEGADO')
                    $fpdf->Cell(0, 5, strtoupper('Denegada'), 0, 0, 'L');
                $fpdf->ln();
                $fpdf->ln();


                /*
                 *
                 * BANCO INTERMEDIARIO
                 *
                 * */
                if (isset($transferencia->intermediary_bank_name)) {
                    $fpdf->SetFont($font, '', $font_bg);
                    $fpdf->SetFillColor(8, 54, 103);
                    $fpdf->SetTextColor(255, 255, 255);

                    $fpdf->Cell(0, 5, utf8_decode("Banco Intermediario"), 0, 1, '', 1);
                    $fpdf->ln();

                    $fpdf->SetTextColor(0, 0, 0);

                    $fpdf->SetFont($font, 'B', 8);
                    $fpdf->Cell(50, 5, strtoupper('Nombre del Banco:'), 0, 0, 'L');
                    $fpdf->SetFont($font, '', 8);
                    $fpdf->Cell(0, 5, strtoupper((isset($transferencia->intermediary_bank_name) ? $transferencia->intermediary_bank_name : ' ')), 0, 0, 'L');
                    $fpdf->ln();

                    $fpdf->SetFont($font, 'B', 8);
                    $fpdf->Cell(50, 5, strtoupper('Cuenta del Banco:'), 0, 0, 'L');
                    $fpdf->SetFont($font, '', 8);
                    $fpdf->Cell(0, 5, strtoupper((isset($transferencia->intermediary_bank_account) ? $transferencia->intermediary_bank_account : ' ')), 0, 0, 'L');
                    $fpdf->ln();

                    $fpdf->SetFont($font, 'B', 8);
                    $fpdf->Cell(50, 5, strtoupper('Referencia del banco:'), 0, 0, 'L');
                    $fpdf->SetFont($font, '', 8);
                    $fpdf->Cell(0, 5, strtoupper((isset($transferencia->intermediary_bank_reference) ? $transferencia->intermediary_bank_reference : '')), 0, 0, 'L');
                    $fpdf->ln();
                    $direccion = json_decode($transferencia->intermediary_bank_address, true);

                    $fpdf->SetFont($font, 'B', 8);
                    $fpdf->Cell(50, 5, strtoupper('Direccion Fisica:'), 0, 0, 'L');
                    $fpdf->SetFont($font, '', 8);
                    $fpdf->Cell(0, 5, strtoupper((isset($direccion['street-1']) ? $direccion['street-1'] : '')), 0, 0, 'L');
                    $fpdf->ln();

                    if (isset($direccion['country'])) {
                        $pais_inter = Tpaises::where('cpais', $direccion['country'])->first();
                        $fpdf->SetFont($font, 'B', 8);
                        $fpdf->Cell(50, 5, strtoupper('Pais:'), 0, 0, 'L');
                        $fpdf->SetFont($font, '', 8);
                        $fpdf->Cell(0, 5, strtoupper((isset($pais_inter->descripcion) ? $pais_inter->descripcion : '')), 0, 0, 'L');
                        $fpdf->ln();

                        $fpdf->SetFont($font, 'B', 8);
                        $fpdf->Cell(50, 5, strtoupper('Ciudad :'), 0, 0, 'L');
                        $fpdf->SetFont($font, '', 8);
                        $fpdf->Cell(0, 5, strtoupper((isset($direccion['city']) ? $direccion['city'] : '')), 0, 0, 'L');
                        $fpdf->ln();

                        $fpdf->SetFont($font, 'B', 8);
                        $fpdf->Cell(50, 5, strtoupper('Codigo Postal (Zip Code):'), 0, 0, 'L');
                        $fpdf->SetFont($font, '', 8);
                        $fpdf->Cell(0, 5, strtoupper((isset($direccion['postal-code']) ? $direccion['postal-code'] : '')), 0, 0, 'L');
                        $fpdf->ln();

                        $fpdf->SetFont($font, 'B', 8);
                        $fpdf->Cell(50, 5, strtoupper('numero ABA / SWIFT:'), 0, 0, 'L');
                        $fpdf->SetFont($font, '', 8);
                        $fpdf->Cell(0, 5, strtoupper((isset($transferencia->intermediary_bank_routing) ? $transferencia->intermediary_bank_routing : '')), 0, 0, 'L');
                        $fpdf->ln();
                        $fpdf->ln();

                    }
                }
                /*
                 *
                 * FINAL BENEFICIARIO
                 *
                 * */
                $fpdf->SetFont($font, '', $font_bg);
                $fpdf->SetFillColor(8, 54, 103);
                $fpdf->SetTextColor(255, 255, 255);

                $fpdf->Cell(0, 5, utf8_decode("Final Beneficiario"), 0, 1, '', 1);
                $fpdf->ln();
                $fpdf->SetTextColor(0, 0, 0);


                $fpdf->SetFont($font, 'B', 8);
                $fpdf->Cell(50, 5, strtoupper('Nombre de Beneficiario: '), 0, 0, 'L');
                $fpdf->SetFont($font, '', 8);
                $fpdf->Cell(0, 5, isset($transferencia->bank_account_name)?strtoupper($transferencia->bank_account_name):'', 0, 0, 'L');
                $fpdf->ln();

                $fpdf->SetFont($font, 'B', 8);
                $fpdf->Cell(50, 5, strtoupper('Cuenta de Beneficiario:'), 0, 0, 'L');
                $fpdf->SetFont($font, '', 8);
                $fpdf->Cell(0, 5, isset($transferencia->bank_account_number)?strtoupper($transferencia->bank_account_number):'', 0, 0, 'L');
                $fpdf->ln();

                if (isset($transferencia->bank_name)) {
                    $fpdf->SetFont($font, 'B', 8);
                    $fpdf->Cell(50, 5, strtoupper('Banco de Beneficiario:'), 0, 0, 'L');
                    $fpdf->SetFont($font, '', 8);
                    $fpdf->Cell(0, 5, strtoupper((isset($transferencia->bank_name) ? $transferencia->bank_name : '')), 0, 0, 'L');
                    $fpdf->ln();
                }


                $direccion2 = json_decode($transferencia->benef_address, true);
                if (isset($direccion2)) {

                    $fpdf->SetFont($font, 'B', 8);
                    $fpdf->Cell(50, 5, strtoupper('Direccion Fisica:'), 0, 0, 'L');
                    $fpdf->SetFont($font, '', 8);
                    $fpdf->Cell(0, 5, strtoupper((isset($direccion2['street-1'])?$direccion2['street-1']:'')), 0, 0, 'L');
                    $fpdf->ln();

                    $pais_ben = Tpaises::where('cpais', $direccion2['country'])->first();
                    $fpdf->SetFont($font, 'B', 8);
                    $fpdf->Cell(50, 5, strtoupper('Pais:'), 0, 0, 'L');
                    $fpdf->SetFont($font, '', 8);
                    $fpdf->Cell(0, 5, strtoupper((isset($pais_ben->descripcion) ? $pais_ben->descripcion : '')), 0, 0, 'L');
                    $fpdf->ln();

                    $fpdf->SetFont($font, 'B', 8);
                    $fpdf->Cell(50, 5, strtoupper('Ciudad:'), 0, 0, 'L');
                    $fpdf->SetFont($font, '', 8);
                    $fpdf->Cell(0, 5, strtoupper((isset($direccion2['city']) ? $direccion2['city'] : '')), 0, 0, 'L');
                    $fpdf->ln();

                    $fpdf->SetFont($font, 'B', 8);
                    $fpdf->Cell(50, 5, strtoupper('Codigo postal (Zip Code):'), 0, 0, 'L');
                    $fpdf->SetFont($font, '', 8);
                    $fpdf->Cell(0, 5, strtoupper((isset($direccion2['postal-code']) ? $direccion2['postal-code'] : '')), 0, 0, 'L');
                    $fpdf->ln();

                }


                $fpdf->setY(60);


            }
            if($referencia->trx_type == 1){
                $transferencia = prime_trust_deposit_trasaction::where('id', $referencia->trx_id)->first();

                $user1 = prime_trust_contacts::where('contact_id', $transferencia->contact_id)->first();

                $fpdf->setY(80);
                $fpdf->SetTextColor(0, 0, 0);


                $fpdf->SetFont($font, 'B', 8);
                $fpdf->Cell(50, 5, strtoupper('Tipo de Transferencia: '), 0, 0, 'L');
                $fpdf->SetFont($font, '', 8);
                $fpdf->Cell(0, 5, strtoupper('Deposito'), 0, 0, 'L');
                $fpdf->ln();

                $fpdf->SetFont($font, 'B', 8);
                $fpdf->Cell(50, 5, strtoupper('Numero de Transferencia:'), 0, 0, 'L');
                $fpdf->SetFont($font, '', 8);
                $fpdf->Cell(0, 5, isset($referencia)?strtoupper('PTA' . $referencia->id):'', 0, 0, 'L');
                $fpdf->ln();

                $fpdf->SetFont($font, 'B', 8);
                $fpdf->Cell(50, 5, strtoupper('Nombre Cliente: '), 0, 0, 'L');
                $fpdf->SetFont($font, '', 8);
                $fpdf->Cell(0, 5, isset($user1->name)?strtoupper($user1->name):'', 0, 0, 'L');
                $fpdf->ln();


                $fpdf->SetFont($font, 'B', 8);
                $fpdf->Cell(50, 5, strtoupper('Cuenta de Cliente:'), 0, 0, 'L');
                $fpdf->SetFont($font, '', 8);
                $fpdf->Cell(0, 5, isset($user1)?strtoupper($user1->account_number):'', 0, 0, 'L');
                $fpdf->ln();

                $fpdf->SetFont($font, 'B', 8);
                $fpdf->Cell(50, 5, strtoupper('Monto:'), 0, 0, 'L');
                $fpdf->SetFont($font, '', 8);
                $fpdf->Cell(0, 5,isset($transferencia->amount)?number_format($transferencia->amount, 2):'', 0, 0, 'L');
                $fpdf->ln();

                $fpdf->SetFont($font, 'B', 8);
                $fpdf->Cell(50, 5, strtoupper('Moneda:'), 0, 0, 'L');
                $fpdf->SetFont($font, '', 8);
                $fpdf->Cell(0, 5, isset($transferencia->currency)?strtoupper($transferencia->currency):'', 0, 0, 'L');
                $fpdf->ln();

                $fpdf->SetFont($font, 'B', 8);
                $fpdf->Cell(50, 5, strtoupper('Estatus:'), 0, 0, 'L');
                $fpdf->SetFont($font, '', 8);
                if ($transferencia->status == 'confirmacion')
                    $fpdf->Cell(0, 5, strtoupper('confirmacion'), 0, 0, 'L');

                if ($transferencia->status == 'settled')
                    $fpdf->Cell(0, 5, strtoupper('Establecida'), 0, 0, 'L');

                if ($transferencia->status == 'reversed')
                    $fpdf->Cell(0, 5, strtoupper('REVERSADA'), 0, 0, 'L');

                if ($transferencia->status == 'cancelled')
                    $fpdf->Cell(0, 5, strtoupper('CANCELADA'), 0, 0, 'L');

                if ($transferencia->status == 'pending')
                    $fpdf->Cell(0, 5, strtoupper('Pendiente'), 0, 0, 'L');

                if ($transferencia->status == 'DENEGADO')
                    $fpdf->Cell(0, 5, strtoupper('Denegada'), 0, 0, 'L');
                $fpdf->ln();

                $fpdf->setY(60);
            }


            $fpdf->SetY(270);

            $fpdf->SetFont($font, '', 7);

            $fpdf->Cell(0, $h, utf8_decode("Compass Bank & Trust Corp."), 0, 0, "C");
            $fpdf->ln();
            $fpdf->Cell(0, $h, "Master: +1 (767) 449 9272 / +1 (786) 408 8178 info@compass-bank.com ", 0, 0, "C");

            $fpdf->Output('', "Transfer Prime Trust request", true);


        } catch (\Exception $e) {
//            $array =[
//              'mensaje'=>$e->getMessage(),
//              'archivo'=>$e->getFile(),
//              'linea'=>$e->getLine(),
//            ];
            return 'Error al crear el recibo';
        }


    }

    public function ver_cripto_tranfer(fpdf $fpdf, $id)
    {
        try {

            $referencia = prime_trust_assets_trasactions::where('id', $id)->first();

            $font = 'Arial';
            $h = 4;
            $h1 = 6;
            $font_sm = 8;
            $font_bg = 14;

            $fpdf->AddPage();
            $fpdf->SetAutoPageBreak(false);
            $fpdf->SetMargins(12, 12);

            $fpdf->Image(public_path('img/mail/mail_tope_compass.jpg'), 5, 0, 200);
            $fpdf->Image(public_path('img/mail/compasslinea03.png'), 5, 285, 200, 4);

            $fpdf->SetFont($font, 'B', 8);
            $fpdf->setY(10);
            $fpdf->Cell(0, 10, Carbon::now()->format('d-m-Y h:i a'), 0, 0, 'R');

            $fpdf->setY(65);
            $fpdf->SetFillColor(8, 54, 103);
            $fpdf->SetTextColor(255, 255, 255);

            $fpdf->SetFont($font, 'B', 15);
            $fpdf->Cell(0, 7, 'Transferencia Cripto Prime Trust', 0, 0, 'C', 1);
            $fpdf->ln();


            $fpdf->setY(80);
            $fpdf->SetTextColor(0, 0, 0);

            if($referencia->trx_quotes_type == 2){

                $transferencia = prime_trust_asset_internal_trasaction::where('id', $referencia->trx_quotes_id)->first();
                $user1 = prime_trust_contacts::where('account_id', $transferencia->acount_id_emisor)->first();
                $user2 = prime_trust_contacts::where('account_id', $transferencia->acount_id_receptor)->first();

                $fpdf->SetFont($font, 'B', 8);
                $fpdf->Cell(50, 5, strtoupper('Tipo de Transferencia: '), 0, 0, 'L');
                $fpdf->SetFont($font, '', 8);
                $fpdf->Cell(0, 5, strtoupper('Interna'), 0, 0, 'L');
                $fpdf->ln();

                $fpdf->SetFont($font, 'B', 8);
                $fpdf->Cell(50, 5, strtoupper('Numero de Transferencia:'), 0, 0, 'L');
                $fpdf->SetFont($font, '', 8);
                $fpdf->Cell(0, 5, strtoupper('PT' . $referencia->id), 0, 0, 'L');
                $fpdf->ln();

                $fpdf->SetFont($font, 'B', 8);
                $fpdf->Cell(50, 5, strtoupper('Nombre Cliente: '), 0, 0, 'L');
                $fpdf->SetFont($font, '', 8);
                $fpdf->Cell(0, 5, strtoupper($user1->name), 0, 0, 'L');
                $fpdf->ln();

                $fpdf->SetFont($font, 'B', 8);
                $fpdf->Cell(50, 5, strtoupper('Nombre de Beneficiario: '), 0, 0, 'L');
                $fpdf->SetFont($font, '', 8);
                $fpdf->Cell(0, 5, strtoupper($user2->name), 0, 0, 'L');
                $fpdf->ln();


//                $fpdf->SetFont($font, 'B', 8);
//                $fpdf->Cell(50, 5, strtoupper('Cuenta de Cliente:'), 0, 0, 'L');
//                $fpdf->SetFont($font, '', 8);
//                $fpdf->Cell(0, 5, strtoupper($user1->account_number), 0, 0, 'L');
//                $fpdf->ln();

                $fpdf->SetFont($font, 'B', 8);
                $fpdf->Cell(50, 5, strtoupper('Monto:'), 0, 0, 'L');
                $fpdf->SetFont($font, '', 8);
                $fpdf->Cell(0, 5,number_format($transferencia->amount, 8), 0, 0, 'L');
                $fpdf->ln();

                $fpdf->SetFont($font, 'B', 8);
                $fpdf->Cell(50, 5, strtoupper('Moneda:'), 0, 0, 'L');
                $fpdf->SetFont($font, '', 8);
                $fpdf->Cell(0, 5, strtoupper($referencia->trx_quotes_asset_type), 0, 0, 'L');
                $fpdf->ln();

                /*
                *
                * FINAL BENEFICIARIO
                *
                * */
//                $fpdf->ln();
//                $fpdf->SetFont($font, '', $font_bg);
//                $fpdf->SetFillColor(8, 54, 103);
//                $fpdf->SetTextColor(255, 255, 255);
//
//                $fpdf->Cell(0, 5, utf8_decode("Final Beneficiario"), 0, 1, '', 1);
//                $fpdf->ln();
                $fpdf->SetTextColor(0, 0, 0);



                $fpdf->SetFont($font, 'B', 8);
                $fpdf->Cell(50, 5, strtoupper('Estatus:'), 0, 0, 'L');
                $fpdf->SetFont($font, '', 8);
                if ($transferencia->status == 'confirmacion')
                    $fpdf->Cell(0, 5, strtoupper('confirmacion'), 0, 0, 'L');

                if ($transferencia->status == 'settled')
                    $fpdf->Cell(0, 5, strtoupper('Establecida'), 0, 0, 'L');

                if ($transferencia->status == 'reversed')
                    $fpdf->Cell(0, 5, strtoupper('REVERSADA'), 0, 0, 'L');

                if ($transferencia->status == 'cancelled')
                    $fpdf->Cell(0, 5, strtoupper('CANCELADA'), 0, 0, 'L');

                if ($transferencia->status == 'pending')
                    $fpdf->Cell(0, 5, strtoupper('Pendiente'), 0, 0, 'L');

                if ($transferencia->status == 'DENEGADO')
                    $fpdf->Cell(0, 5, strtoupper('Denegada'), 0, 0, 'L');

                if ($transferencia->status == 'executed_pending_settlement')
                    $fpdf->Cell(0, 5, strtoupper('Pendiente por ejecutar'), 0, 0, 'L');
                $fpdf->ln();
                $fpdf->ln();



            }

            if($referencia->trx_quotes_type == 3){
                $transferencia = prime_trust_asset_disbursement_trasaction::where('id', $referencia->trx_quotes_id)->first();
                $user1 = prime_trust_contacts::where('contact_id', $transferencia->contact_id)->first();
//                $user2 = prime_trust_contacts::where('account_id', $transferencia->acount_id_receptor)->first();

                $fpdf->SetFont($font, 'B', 8);
                $fpdf->Cell(50, 5, strtoupper('Tipo de Transferencia: '), 0, 0, 'L');
                $fpdf->SetFont($font, '', 8);
                $fpdf->Cell(0, 5, strtoupper('Externa'), 0, 0, 'L');
                $fpdf->ln();

                $fpdf->SetFont($font, 'B', 8);
                $fpdf->Cell(50, 5, strtoupper('Numero de Transferencia:'), 0, 0, 'L');
                $fpdf->SetFont($font, '', 8);
                $fpdf->Cell(0, 5, strtoupper('PT' . $referencia->id), 0, 0, 'L');
                $fpdf->ln();

                $fpdf->SetFont($font, 'B', 8);
                $fpdf->Cell(50, 5, strtoupper('Nombre Cliente: '), 0, 0, 'L');
                $fpdf->SetFont($font, '', 8);
                $fpdf->Cell(0, 5, strtoupper($user1->name), 0, 0, 'L');
                $fpdf->ln();



//                $fpdf->SetFont($font, 'B', 8);
//                $fpdf->Cell(50, 5, strtoupper('Cuenta de Cliente:'), 0, 0, 'L');
//                $fpdf->SetFont($font, '', 8);
//                $fpdf->Cell(0, 5, strtoupper($user1->account_number), 0, 0, 'L');
//                $fpdf->ln();

                $fpdf->SetFont($font, 'B', 8);
                $fpdf->Cell(50, 5, strtoupper('Monto:'), 0, 0, 'L');
                $fpdf->SetFont($font, '', 8);
                $fpdf->Cell(0, 5,number_format($transferencia->amount, 8), 0, 0, 'L');
                $fpdf->ln();

                $fpdf->SetFont($font, 'B', 8);
                $fpdf->Cell(50, 5, strtoupper('Moneda:'), 0, 0, 'L');
                $fpdf->SetFont($font, '', 8);
                $fpdf->Cell(0, 5, strtoupper($referencia->trx_quotes_asset_type), 0, 0, 'L');
                $fpdf->ln();

                /*
               *
               * FINAL BENEFICIARIO
               *
               * */
//                $fpdf->ln();
//                $fpdf->SetFont($font, '', $font_bg);
//                $fpdf->SetFillColor(8, 54, 103);
//                $fpdf->SetTextColor(255, 255, 255);
//
//                $fpdf->Cell(0, 5, utf8_decode("Final Beneficiario"), 0, 1, '', 1);
//                $fpdf->ln();
                $fpdf->SetTextColor(0, 0, 0);


                $fpdf->SetFont($font, 'B', 8);
                $fpdf->Cell(50, 5, strtoupper('Estatus:'), 0, 0, 'L');
                $fpdf->SetFont($font, '', 8);
                if ($transferencia->status == 'confirmacion')
                    $fpdf->Cell(0, 5, strtoupper('confirmacion'), 0, 0, 'L');

                if ($transferencia->status == 'settled')
                    $fpdf->Cell(0, 5, strtoupper('Establecida'), 0, 0, 'L');

                if ($transferencia->status == 'reversed')
                    $fpdf->Cell(0, 5, strtoupper('REVERSADA'), 0, 0, 'L');

                if ($transferencia->status == 'cancelled')
                    $fpdf->Cell(0, 5, strtoupper('CANCELADA'), 0, 0, 'L');

                if ($transferencia->status == 'pending')
                    $fpdf->Cell(0, 5, strtoupper('Pendiente'), 0, 0, 'L');

                if ($transferencia->status == 'DENEGADO')
                    $fpdf->Cell(0, 5, strtoupper('Denegada'), 0, 0, 'L');

                if ($transferencia->status == 'executed_pending_settlement')
                    $fpdf->Cell(0, 5, strtoupper('Pendiente por ejecutar'), 0, 0, 'L');
                $fpdf->ln();
                $fpdf->ln();
            }


            if($referencia->trx_quotes_type == 1){
                $transferencia = prime_trust_asset_deposit_trasaction::where('id', $referencia->trx_quotes_id)->first();
                $user1 = prime_trust_contacts::where('contact_id', $transferencia->contact_id)->first();

                $fpdf->setY(80);
                $fpdf->SetTextColor(0, 0, 0);


                $fpdf->SetFont($font, 'B', 8);
                $fpdf->Cell(50, 5, strtoupper('Tipo de Transferencia: '), 0, 0, 'L');
                $fpdf->SetFont($font, '', 8);
                $fpdf->Cell(0, 5, strtoupper('Deposito'), 0, 0, 'L');
                $fpdf->ln();

                $fpdf->SetFont($font, 'B', 8);
                $fpdf->Cell(50, 5, strtoupper('Numero de Transferencia:'), 0, 0, 'L');
                $fpdf->SetFont($font, '', 8);
                $fpdf->Cell(0, 5, isset($referencia)?strtoupper('PT' . $referencia->id):'', 0, 0, 'L');
                $fpdf->ln();

                $fpdf->SetFont($font, 'B', 8);
                $fpdf->Cell(50, 5, strtoupper('Nombre Cliente: '), 0, 0, 'L');
                $fpdf->SetFont($font, '', 8);
                $fpdf->Cell(0, 5, isset($user1->name)?strtoupper($user1->name):'', 0, 0, 'L');
                $fpdf->ln();


                $fpdf->SetFont($font, 'B', 8);
                $fpdf->Cell(50, 5, strtoupper('Cuenta de Cliente:'), 0, 0, 'L');
                $fpdf->SetFont($font, '', 8);
                $fpdf->Cell(0, 5, isset($user1)?strtoupper($user1->account_number):'', 0, 0, 'L');
                $fpdf->ln();

                $fpdf->SetFont($font, 'B', 8);
                $fpdf->Cell(50, 5, strtoupper('Monto:'), 0, 0, 'L');
                $fpdf->SetFont($font, '', 8);
                $fpdf->Cell(0, 5,isset($transferencia->amount)?number_format($transferencia->amount, 8):'', 0, 0, 'L');
                $fpdf->ln();

                $fpdf->SetFont($font, 'B', 8);
                $fpdf->Cell(50, 5, strtoupper('Moneda:'), 0, 0, 'L');
                $fpdf->SetFont($font, '', 8);
                $fpdf->Cell(0, 5, isset($referencia->trx_quotes_asset_type)?strtoupper($referencia->trx_quotes_asset_type):'', 0, 0, 'L');
                $fpdf->ln();

                $fpdf->SetFont($font, 'B', 8);
                $fpdf->Cell(50, 5, strtoupper('Estatus:'), 0, 0, 'L');
                $fpdf->SetFont($font, '', 8);
                if ($transferencia->status == 'confirmacion')
                    $fpdf->Cell(0, 5, strtoupper('confirmacion'), 0, 0, 'L');

                if ($transferencia->status == 'settled')
                    $fpdf->Cell(0, 5, strtoupper('Establecida'), 0, 0, 'L');

                if ($transferencia->status == 'reversed')
                    $fpdf->Cell(0, 5, strtoupper('REVERSADA'), 0, 0, 'L');

                if ($transferencia->status == 'cancelled')
                    $fpdf->Cell(0, 5, strtoupper('CANCELADA'), 0, 0, 'L');

                if ($transferencia->status == 'pending')
                    $fpdf->Cell(0, 5, strtoupper('Pendiente'), 0, 0, 'L');

                if ($transferencia->status == 'DENEGADO')
                    $fpdf->Cell(0, 5, strtoupper('Denegada'), 0, 0, 'L');
                $fpdf->ln();

                $fpdf->setY(60);
            }


            $fpdf->SetY(270);

            $fpdf->SetFont($font, '', 7);

            $fpdf->Cell(0, $h, utf8_decode("Compass Bank & Trust Corp."), 0, 0, "C");
            $fpdf->ln();
            $fpdf->Cell(0, $h, "Master: +1 (767) 449 9272 / +1 (786) 408 8178 info@compass-bank.com ", 0, 0, "C");

            $fpdf->Output('', " Cripto Transfer Prime Trust request", true);


        } catch (\Exception $e) {

            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }


    }

    public function reporte_view(){
        $title ='Reporte diario de Transferencias Prime Trust';
        return view('mods.PrimeTrust.transfer.form_reporte',compact('title'));

    }

    public function reporte(Fpdf $fpdf, $fecha){
        $data=null;
        $header=[];

        $fecha2 = Carbon::createFromFormat('Y-m-d',$fecha)->format('Ymd');
        $i = 1;
        $url ='/v2/funds-transfers?sort=-created-at&filter[created-at gte]='.$fecha2.'T00:00:00Z&page[size]=20&page[number]='.$i.'';

        $response = Utils::curl($url, 'GET', $data, $header);
        $i = $response['meta']['page-count'];


        $font = 'Arial';
        $h = 4;
        $h1 = 6;
        $font_sm = 8;
        $font_bg = 14;

        $fpdf->AddPage('l');
        $fpdf->SetAutoPageBreak(false);
        $fpdf->SetMargins(12, 12);

        $fpdf->Image(public_path('img/logo.png'), 5, 10, 100);

        $fpdf->SetFont($font, 'B', 8);
        $fpdf->setY(10);
        $fpdf->Cell(0, 10, Carbon::now()->format('d-m-Y h:i a'), 0, 0, 'R');

        $fpdf->setY(35);
        $fpdf->SetFillColor(8, 54, 103);
        $fpdf->SetTextColor(255, 255, 255);

        $fpdf->SetFont($font, 'B', 15);
        $fpdf->Cell(0, 7, strtoupper('Reporte de transferencias diarios fecha: '). $fecha, 0, 0, 'C', 1);


        $fpdf->setY(45);
        $fpdf->SetFont($font, 'B', 8);
        $fpdf->SetFillColor(218, 218, 214);
        $fpdf->SetTextColor(0, 0, 0);
        $fpdf->Cell(90, 7, strtoupper('Nombre Cliente'), 1, 0, 'C',1);
        $fpdf->Cell(40, 7, strtoupper('Numero de cuenta'), 1, 0, 'C',1);
        $fpdf->Cell(40, 7, strtoupper('Tipo'), 1, 0, 'C',1);
        $fpdf->Cell(60, 7, strtoupper('Monto'), 1, 0, 'C',1);
        $fpdf->Cell(0, 7, strtoupper('Estatus'), 1, 0, 'C',1);
        $fpdf->ln();

        if(count($response['data']) != 0){

            foreach ($response['data'] as $data){
                $account_id = str_replace('/v2/accounts/','',$data['relationships']['account']['links']['related']);
                $contacto = prime_trust_contacts::where('account_id',$account_id)->first();

                $fpdf->Cell(90, 7, strtoupper($contacto->name), 1, 0, 'C');
                $fpdf->Cell(40, 7, strtoupper($contacto->account_number), 1, 0, 'C');
                switch ($data['attributes']['funds-transfer-type']){
                    case'wire':
                        $fpdf->Cell(40, 7, strtoupper('WIRE'), 1, 0, 'C');
                        break;
                    case'ach':
                        $fpdf->Cell(40, 7, strtoupper('ACH'), 1, 0, 'C');
                        break;
                    case'wire_international':
                        $fpdf->Cell(40, 7, strtoupper('WIRE International'), 1, 0, 'C');
                        break;
                    default:
                        $fpdf->Cell(40, 7, strtoupper('Interna'), 1, 0, 'C');
                        break;
                }
                $fpdf->Cell(60, 7, strtoupper(number_format($data['attributes']['amount'], 2).' '. $data['attributes']['currency-type']), 1, 0, 'C');

                switch ($data['attributes']['status']){
                    case'pending':
                        $fpdf->Cell(0, 7, strtoupper('PENDIENTE'), 1, 0, 'C');
                        break;

                    case'confirmacion':
                        $fpdf->Cell(0, 7, strtoupper('confirmacion'), 1, 0, 'C');
                        break;
                    case'settled':
                        $fpdf->Cell(0, 7, strtoupper('ESTABLECIDA'), 1, 0, 'C');
                        break;
                    case'reversed':
                        $fpdf->Cell(0, 7, strtoupper('REVERSADA'), 1, 0, 'C');
                        break;
                    case'cancelled':
                        $fpdf->Cell(0, 7, strtoupper('CANCELADA'), 1, 0, 'C');
                        break;
                    case'DENEGADO':
                        $fpdf->Cell(0, 7, strtoupper('DENEGADA'), 1, 0, 'C');
                        break;
                    case'executed_pending_settlement':
                        $fpdf->Cell(0, 7, strtoupper('LIQUIDACION PENDIENTE'), 1, 0, 'C');
                        break;
                }
                $fpdf->ln();


            }

            $fpdf->SetY(200);
            $fpdf->SetFont($font, '', 7);
            $fpdf->Cell(0, $h, utf8_decode("Compass Bank & Trust Corp."), 0, 0, "C");
            $fpdf->ln();
            $fpdf->Cell(0, $h, "Master: +1 (767) 449 9272 / +1 (786) 408 8178 info@compass-bank.com ", 0, 0, "C");



            if(isset($response['links']['next'])){


                for ($i = 2; $i<=$response['meta']['page-count'] ; $i++){
                    $url = $response['links']['next'];

                    $response = Utils::curl($url, 'GET', $data, $header);

                    $fpdf->AddPage('l');
                    $fpdf->SetAutoPageBreak(false);
                    $fpdf->SetMargins(12, 12);

                    $fpdf->Image(public_path('img/logo.png'), 5, 10, 100);

                    $fpdf->SetFont($font, 'B', 8);
                    $fpdf->setY(10);
                    $fpdf->Cell(0, 10, Carbon::now()->format('d-m-Y h:i a'), 0, 0, 'R');

                    $fpdf->setY(35);
                    $fpdf->SetFillColor(8, 54, 103);
                    $fpdf->SetTextColor(255, 255, 255);

                    $fpdf->SetFont($font, 'B', 15);
                    $fpdf->Cell(0, 7, strtoupper('Reporte de transferencias diarios fecha: '). $fecha, 0, 0, 'C', 1);


                    $fpdf->setY(45);
                    $fpdf->SetFont($font, 'B', 8);
                    $fpdf->SetFillColor(218, 218, 214);
                    $fpdf->SetTextColor(0, 0, 0);
                    $fpdf->Cell(90, 7, strtoupper('Nombre Cliente'), 1, 0, 'C',1);
                    $fpdf->Cell(40, 7, strtoupper('Numero de cuenta'), 1, 0, 'C',1);
                    $fpdf->Cell(40, 7, strtoupper('Tipo'), 1, 0, 'C',1);
                    $fpdf->Cell(60, 7, strtoupper('Monto'), 1, 0, 'C',1);
                    $fpdf->Cell(0, 7, strtoupper('Estatus'), 1, 0, 'C',1);
                    $fpdf->ln();

                    foreach ($response['data'] as $data){
                        $account_id = str_replace('/v2/accounts/','',$data['relationships']['account']['links']['related']);
                        $contacto = prime_trust_contacts::where('account_id',$account_id)->first();

                        $fpdf->Cell(90, 7, strtoupper((isset($contacto->name)?$contacto->name:' ')), 1, 0, 'C');
                        $fpdf->Cell(40, 7, strtoupper((isset($contacto->account_number)??'')), 1, 0, 'C');
                        switch ($data['attributes']['funds-transfer-type']){
                            case'wire':
                                $fpdf->Cell(40, 7, strtoupper('WIRE'), 1, 0, 'C');
                                break;
                            case'ach':
                                $fpdf->Cell(40, 7, strtoupper('ACH'), 1, 0, 'C');
                                break;
                            case'wire_international':
                                $fpdf->Cell(40, 7, strtoupper('WIRE International'), 1, 0, 'C');
                                break;
                            default:
                                $fpdf->Cell(40, 7, strtoupper('Interna'), 1, 0, 'C');
                                break;
                        }
                        $fpdf->Cell(60, 7, strtoupper(number_format($data['attributes']['amount'], 2).' '. $data['attributes']['currency-type']), 1, 0, 'C');

                        switch ($data['attributes']['status']){
                            case'pending':
                                $fpdf->Cell(0, 7, strtoupper('PENDIENTE'), 1, 0, 'C');
                                break;

                            case'confirmacion':
                                $fpdf->Cell(0, 7, strtoupper('confirmacion'), 1, 0, 'C');
                                break;
                            case'settled':
                                $fpdf->Cell(0, 7, strtoupper('ESTABLECIDA'), 1, 0, 'C');
                                break;
                            case'reversed':
                                $fpdf->Cell(0, 7, strtoupper('REVERSADA'), 1, 0, 'C');
                                break;
                            case'cancelled':
                                $fpdf->Cell(0, 7, strtoupper('CANCELADA'), 1, 0, 'C');
                                break;
                            case'DENEGADO':
                                $fpdf->Cell(0, 7, strtoupper('DENEGADA'), 1, 0, 'C');
                                break;
                            case'executed_pending_settlement':
                                $fpdf->Cell(0, 7, strtoupper('LIQUIDACION PENDIENTE'), 1, 0, 'C');
                                break;
                        }
                        $fpdf->ln();


                    }

                    $fpdf->SetY(200);
                    $fpdf->SetFont($font, '', 7);
                    $fpdf->Cell(0, $h, utf8_decode("Compass Bank & Trust Corp."), 0, 0, "C");
                    $fpdf->ln();
                    $fpdf->Cell(0, $h, "Master: +1 (767) 449 9272 / +1 (786) 408 8178 info@compass-bank.com ", 0, 0, "C");


                }


            }

        }else{

            $fpdf->SetFont($font, 'B', 15);
            $fpdf->Cell(0, 7, strtoupper('No hay registros de Transferencias el dia: '). $fecha, 0, 0, 'C', 1);

        }




        $fpdf->Output('', "Transfer Prime Trust request", true);


    }



    public function reporte_asset_view(){
        $title ='Reporte diario de Assets Prime Trust';
        return view('mods.PrimeTrust.assets.form_reporte',compact('title'));

    }

    public function reporte_asset(Fpdf $fpdf, $fecha){
        $data=null;
        $header=[];

        $fecha2 = Carbon::createFromFormat('Y-m-d',$fecha)->format('Ymd');
        $i = 1;
        $url ='/v2/asset-transfers?sort=-created-at&filter[created-at gte]='.$fecha2.'T00:00:00Z&page[size]=20&page[number]='.$i.'';

        $response = Utils::curl($url, 'GET', $data, $header);
        $i = $response['meta']['page-count'];



        $font = 'Arial';
        $h = 4;
        $h1 = 6;
        $font_sm = 8;
        $font_bg = 14;

        $fpdf->AddPage('l');
        $fpdf->SetAutoPageBreak(false);
        $fpdf->SetMargins(12, 12);

        $fpdf->Image(public_path('img/logo.png'), 5, 10, 100);

        $fpdf->SetFont($font, 'B', 8);
        $fpdf->setY(10);
        $fpdf->Cell(0, 10, Carbon::now()->format('d-m-Y h:i a'), 0, 0, 'R');

        $fpdf->setY(35);
        $fpdf->SetFillColor(8, 54, 103);
        $fpdf->SetTextColor(255, 255, 255);

        $fpdf->SetFont($font, 'B', 15);
        $fpdf->Cell(0, 7, strtoupper('Reporte de Assets diarios fecha: '). $fecha, 0, 0, 'C', 1);


        $fpdf->setY(45);
        $fpdf->SetFont($font, 'B', 8);
        $fpdf->SetFillColor(218, 218, 214);
        $fpdf->SetTextColor(0, 0, 0);
        $fpdf->Cell(90, 7, strtoupper('Nombre Cliente'), 1, 0, 'C',1);
        $fpdf->Cell(40, 7, strtoupper('Numero de cuenta'), 1, 0, 'C',1);
        $fpdf->Cell(40, 7, strtoupper('Tipo de Asset'), 1, 0, 'C',1);
        $fpdf->Cell(60, 7, strtoupper('Monto'), 1, 0, 'C',1);
        $fpdf->Cell(0, 7, strtoupper('Estatus'), 1, 0, 'C',1);
        $fpdf->ln();

        if(count($response['data']) != 0){

            foreach ($response['data'] as $data){

                $asset =str_replace('/v2/assets/','',$data['relationships']['asset']['links']['related']);
                $asset = prime_trust_crypto_assets::where('asset_id',$asset)->first();


                $contacto =str_replace('/v2/contacts/','',$data['relationships']['contact']['links']['related']);
                $contacto= prime_trust_contacts::where('contact_id', $contacto)->first();

                $fpdf->Cell(90, 7, strtoupper((isset($contacto->name)?$contacto->name:'')), 1, 0, 'C');
                $fpdf->Cell(40, 7, strtoupper((isset($contacto->account_number)?$contacto->account_number:'')), 1, 0, 'C');
                $fpdf->Cell(40, 7, strtoupper($asset->asset_type), 1, 0, 'C');
                $fpdf->Cell(60, 7, strtoupper(number_format($data['attributes']['unit-count'], 8)), 1, 0, 'C');

                switch ($data['attributes']['status']){
                    case'pending':
                        $fpdf->Cell(0, 7, strtoupper('PENDIENTE'), 1, 0, 'C');
                        break;

                    case'confirmacion':
                        $fpdf->Cell(0, 7, strtoupper('confirmacion'), 1, 0, 'C');
                        break;
                    case'settled':
                        $fpdf->Cell(0, 7, strtoupper('ESTABLECIDA'), 1, 0, 'C');
                        break;
                    case'reversed':
                        $fpdf->Cell(0, 7, strtoupper('REVERSADA'), 1, 0, 'C');
                        break;
                    case'cancelled':
                        $fpdf->Cell(0, 7, strtoupper('CANCELADA'), 1, 0, 'C');
                        break;
                    case'DENEGADO':
                        $fpdf->Cell(0, 7, strtoupper('DENEGADA'), 1, 0, 'C');
                        break;
                    case'executed_pending_settlement':
                        $fpdf->Cell(0, 7, strtoupper('LIQUIDACION PENDIENTE'), 1, 0, 'C');
                        break;
                }
                $fpdf->ln();


            }

            $fpdf->SetY(200);
            $fpdf->SetFont($font, '', 7);
            $fpdf->Cell(0, $h, utf8_decode("Compass Bank & Trust Corp."), 0, 0, "C");
            $fpdf->ln();
            $fpdf->Cell(0, $h, "Master: +1 (767) 449 9272 / +1 (786) 408 8178 info@compass-bank.com ", 0, 0, "C");



            if(isset($response['links']['next'])){


                for ($i = 2; $i<=$response['meta']['page-count'] ; $i++){
                    $url = $response['links']['next'];

                    $response = Utils::curl($url, 'GET', $data, $header);

                    $fpdf->AddPage('l');
                    $fpdf->SetAutoPageBreak(false);
                    $fpdf->SetMargins(12, 12);

                    $fpdf->Image(public_path('img/logo.png'), 5, 10, 100);

                    $fpdf->SetFont($font, 'B', 8);
                    $fpdf->setY(10);
                    $fpdf->Cell(0, 10, Carbon::now()->format('d-m-Y h:i a'), 0, 0, 'R');

                    $fpdf->setY(35);
                    $fpdf->SetFillColor(8, 54, 103);
                    $fpdf->SetTextColor(255, 255, 255);

                    $fpdf->SetFont($font, 'B', 15);
                    $fpdf->Cell(0, 7, strtoupper('Reporte de transferencias diarios fecha: '). $fecha, 0, 0, 'C', 1);


                    $fpdf->setY(45);
                    $fpdf->SetFont($font, 'B', 8);
                    $fpdf->SetFillColor(218, 218, 214);
                    $fpdf->SetTextColor(0, 0, 0);
                    $fpdf->Cell(90, 7, strtoupper('Nombre Cliente'), 1, 0, 'C',1);
                    $fpdf->Cell(40, 7, strtoupper('Numero de cuenta'), 1, 0, 'C',1);
                    $fpdf->Cell(40, 7, strtoupper('Tipo'), 1, 0, 'C',1);
                    $fpdf->Cell(60, 7, strtoupper('Monto'), 1, 0, 'C',1);
                    $fpdf->Cell(0, 7, strtoupper('Estatus'), 1, 0, 'C',1);
                    $fpdf->ln();

                    foreach ($response['data'] as $data){
                        $asset =str_replace('/v2/assets/','',$data['relationships']['asset']['links']['related']);
                        $asset = prime_trust_crypto_assets::where('asset_id',$asset)->first();


                        $contacto =str_replace('/v2/contacts/','',$data['relationships']['contact']['links']['related']);
                        $contacto = prime_trust_contacts::where('contact_id', $contacto)->first();

                        $fpdf->Cell(90, 7, strtoupper((isset($contacto->name)?$contacto->name:'')), 1, 0, 'C');
                        $fpdf->Cell(40, 7, strtoupper((isset($contacto->account_number)?$contacto->account_number:'')), 1, 0, 'C');
                        $fpdf->Cell(60, 7, strtoupper($asset->asset_type), 1, 0, 'C');
                        $fpdf->Cell(60, 7, strtoupper($data['attributes']['unit-count']), 1, 0, 'C');

                        switch ($data['attributes']['status']){
                            case'pending':
                                $fpdf->Cell(0, 7, strtoupper('PENDIENTE'), 1, 0, 'C');
                                break;

                            case'confirmacion':
                                $fpdf->Cell(0, 7, strtoupper('confirmacion'), 1, 0, 'C');
                                break;
                            case'settled':
                                $fpdf->Cell(0, 7, strtoupper('ESTABLECIDA'), 1, 0, 'C');
                                break;
                            case'reversed':
                                $fpdf->Cell(0, 7, strtoupper('REVERSADA'), 1, 0, 'C');
                                break;
                            case'cancelled':
                                $fpdf->Cell(0, 7, strtoupper('CANCELADA'), 1, 0, 'C');
                                break;
                            case'DENEGADO':
                                $fpdf->Cell(0, 7, strtoupper('DENEGADA'), 1, 0, 'C');
                                break;
                            case'executed_pending_settlement':
                                $fpdf->Cell(0, 7, strtoupper('LIQUIDACION PENDIENTE'), 1, 0, 'C');
                                break;
                        }
                        $fpdf->ln();



                    }

                    $fpdf->SetY(200);
                    $fpdf->SetFont($font, '', 7);
                    $fpdf->Cell(0, $h, utf8_decode("Compass Bank & Trust Corp."), 0, 0, "C");
                    $fpdf->ln();
                    $fpdf->Cell(0, $h, "Master: +1 (767) 449 9272 / +1 (786) 408 8178 info@compass-bank.com ", 0, 0, "C");


                }


            }

        }else{

            $fpdf->SetFont($font, 'B', 15);
            $fpdf->Cell(0, 7, strtoupper('No hay registros de Transferencias el dia: '). $fecha, 0, 0, 'C', 1);

        }




        $fpdf->Output('', "Transfer Prime Trust request", true);


    }

    public function fiaTransactionsView(){
        $title ='Reporte de Transferencias USD Prime Trust';
        $route = 'Prime_trustContactos.reporte.tranferences.report';
        return view('mods.PrimeTrust.transfer.form_reporte_rango_fechas',compact('title','route'));
    }

    public function fiatTransactionsFromRange(Request $request){
        try{
            $desde = Carbon::createFromFormat('d-m-Y',$request->desde)->format('Y-m-d 00:00:00');
            $hasta = Carbon::createFromFormat('d-m-Y',$request->hasta)->format('Y-m-d 23:59:59');

            $trxs = prime_trust_cash_trasaction::where('created_at','>=',$desde)->where('created_at','<=',$hasta)->orderBy('created_at','ASC')->get();
            $fpdf = new Fpdf();

            $font = 'Arial';
            $h = 4;

            $fpdf->AddPage('l');
            $fpdf->SetAutoPageBreak(true,30);
            $fpdf->SetMargins(12, 12);

            $fpdf->Image(public_path('img/logo.png'), 5, 10, 100);

            $fpdf->SetFont($font, 'B', 8);
            $fpdf->setY(10);
            $fpdf->Cell(0, 10, Carbon::now()->format('d-m-Y h:i a'), 0, 0, 'R');

            $fpdf->setY(35);
            $fpdf->SetFillColor(8, 54, 103);
            $fpdf->SetTextColor(255, 255, 255);

            $fpdf->SetFont($font, 'B', 15);
            $fpdf->Cell(0, 7, strtoupper('Reporte de movimientos desde '). $request->desde . ' hasta ' .$request->hasta, 0, 0, 'C', 1);

            //Se tienen 3 tipos de transacciones, en caso de tener deposito, guardo en el array el id del especifico para buscarlo
            $depositoGeneral = [];
            $depositoEsp = [];
            $internaGeneral = [];
            $externaGeneral = [];
            $externaEsp =[];
            $idContacts = [];

            foreach ($trxs as $trx){
                //Hago un array con los ids de los contactos para buscarlos
                if (!in_array($trx->trx_contact,$idContacts))
                    array_push($idContacts,$trx->trx_contact);

                switch ($trx->trx_type){
                    case 1:
                        array_push($depositoGeneral,$trx);
                        array_push($depositoEsp,$trx->trx_id);
                        break;
                    case 2:
                        array_push($internaGeneral,$trx);
                        if (!in_array($trx->trx_receptor_contact_id,$idContacts))
                            array_push($idContacts,$trx->trx_receptor_contact_id);
                        break;
                    case 3:
                        array_push($externaGeneral,$trx);
                        array_push($externaEsp,$trx->trx_id);
                        break;
                }
            }

            $contacts = prime_trust_contacts::select()->whereIn('contact_id',$idContacts)->get()->keyBy('contact_id');

            if (count($depositoGeneral) > 0){

                $deposits = prime_trust_deposit_trasaction::whereIn('id',$depositoEsp)->get()->keyBy('id');

                if (!isset($deposits))
                    throw new \Exception('Error con la cantidad de depositos en tabla especifica');

                $fpdf->setY(45);
                $fpdf->SetFont($font, 'B', 12);
                $fpdf->SetFillColor(47, 81, 86);
                $fpdf->SetTextColor(255, 255, 255);
                $fpdf->Cell(0, 7, utf8_decode('DEPOSITO'),1,0,'C',1);
                $fpdf->SetFont($font, 'B', 8);
                $fpdf->ln();
                $fpdf->SetFillColor(218, 218, 214);
                $fpdf->SetTextColor(0, 0, 0);
                $fpdf->Cell(15, 7, strtoupper('ID'), 1, 0, 'C',1);
                $fpdf->Cell(60, 7, strtoupper('Nombre Cliente'), 1, 0, 'C',1);
                $fpdf->Cell(36, 7, strtoupper(utf8_decode('Número de cuenta')), 1, 0, 'C',1);
                $fpdf->Cell(32, 7, strtoupper('Referencia'), 1, 0, 'C',1);
                $fpdf->Cell(40, 7, strtoupper('Monto'), 1, 0, 'C',1);
                $fpdf->Cell(20, 7, strtoupper('Moneda'), 1, 0, 'C',1);
                $fpdf->Cell(40, 7, strtoupper('Estatus'), 1, 0, 'C',1);
                $fpdf->Cell(30, 7, strtoupper('Fecha'), 1, 0, 'C',1);
                $fpdf->ln();
                $fpdf->SetFillColor(255, 255, 255);

                foreach ($depositoGeneral as $trx){
                    $fpdf->Cell(15, 7, strtoupper('PT' . $trx->id), 1, 0, 'C',1);
                    $fpdf->Cell(60, 7, utf8_decode(strlen($contacts[$trx->trx_contact]->name) > 30 ? (substr($contacts[$trx->trx_contact]->name,0,30). '...'): ($contacts[$trx->trx_contact]->name)), 1, 0, 'C',1);
                    $fpdf->Cell(36, 7, utf8_decode($contacts[$trx->trx_contact]->account_number), 1, 0, 'C',1);
                    $fpdf->Cell(32, 7, strtoupper($deposits[$trx->trx_id]->reference), 1, 0, 'C',1);
                    $fpdf->Cell(40, 7, strtoupper($deposits[$trx->trx_id]->amount), 1, 0, 'C',1);
                    $fpdf->Cell(20, 7, strtoupper($deposits[$trx->trx_id]->currency), 1, 0, 'C',1);
                    $fpdf->Cell(40, 7, strtoupper(utf8_decode($this->getStateSpanish($deposits[$trx->trx_id]->status))), 1, 0, 'C',1);
                    $fpdf->Cell(30, 7, strtoupper($deposits[$trx->trx_id]->created_at), 1, 0, 'C',1);
                    $fpdf->ln();
                }
                if (count($externaGeneral) > 0 || count($internaGeneral) > 0){
                    $fpdf->AddPage('l');
                }

            }

            if (count($internaGeneral) > 0){

                if (count($depositoGeneral) == 0) {
                    $fpdf->setY(45);
                }

                $fpdf->SetFont($font, 'B', 12);
                $fpdf->SetFillColor(40, 81, 86);
                $fpdf->SetTextColor(255, 255, 255);
                $fpdf->Cell(0, 7, utf8_decode('INTERNA'),1,0,'C',1);
                $fpdf->ln();
                $fpdf->SetFont($font, 'B', 8);
                $fpdf->SetFillColor(218, 218, 214);
                $fpdf->SetTextColor(0, 0, 0);
                $fpdf->Cell(15, 7, strtoupper('ID'), 1, 0, 'C',1);
                $fpdf->Cell(63, 7, strtoupper('Nombre Cliente Emisor'), 1, 0, 'C',1);
                $fpdf->Cell(63, 7, strtoupper('Nombre Cliente Receptor'), 1, 0, 'C',1);
                $fpdf->Cell(37, 7, strtoupper('Monto'), 1, 0, 'C',1);
                $fpdf->Cell(35, 7, strtoupper('Moneda'), 1, 0, 'C',1);
                $fpdf->Cell(30, 7, strtoupper('Estatus'), 1, 0, 'C',1);
                $fpdf->Cell(30, 7, strtoupper('Fecha'), 1, 0, 'C',1);
                $fpdf->ln();
                $fpdf->SetFillColor(255, 255, 255);
                foreach ($internaGeneral as $trx){
                    $fpdf->Cell(15, 7, strtoupper('PT' . $trx->id), 1, 0, 'C',1);
                    $fpdf->Cell(63, 7, utf8_decode(strlen($contacts[$trx->trx_contact]->name) > 30 ? (substr($contacts[$trx->trx_contact]->name,0,30). '...'): ($contacts[$trx->trx_contact]->name)), 1, 0, 'C',1);
                    $fpdf->Cell(63, 7, utf8_decode(strlen($contacts[$trx->trx_receptor_contact_id]->name) > 30 ? (substr($contacts[$trx->trx_receptor_contact_id]->name,0,30). '...'): ($contacts[$trx->trx_receptor_contact_id]->name)), 1, 0, 'C',1);
                    $fpdf->Cell(37, 7, strtoupper(strlen($trx->trx_amount) > 15 ? (substr($trx->trx_amount,0,15). '...'): ($trx->trx_amount)), 1, 0, 'C',1);
                    $fpdf->Cell(35, 7, strtoupper($trx->trx_currency), 1, 0, 'C',1);
                    $fpdf->Cell(30, 7, strtoupper(utf8_decode($this->getStateSpanish($trx->trx_status))), 1, 0, 'C',1);
                    $fpdf->Cell(30, 7, strtoupper($trx->created_at), 1, 0, 'C',1);
                    $fpdf->ln();
                }

                if (count($externaGeneral) > 0 ){
                    $fpdf->AddPage('l');
                }
            }

            if (count($externaGeneral) > 0){

                $externals = prime_trust_external_trasaction::whereIn('id',$externaEsp)->get()->keyBy('id');

                if (!isset($externals))
                    throw new \Exception('Error con la cantidad de trans externas en tabla especifica');

                if (count($depositoGeneral) == 0 && count($internaGeneral) == 0){
                    $fpdf->setY(45);
                }

                $fpdf->SetFont($font, 'B', 12);
                $fpdf->SetFillColor(40, 81, 86);
                $fpdf->SetTextColor(255, 255, 255);
                $fpdf->Cell(0, 7, utf8_decode('EXTERNA'),1,0,'C',1);
                $fpdf->SetFont($font, 'B', 8);
                $fpdf->ln();
                $fpdf->SetFillColor(218, 218, 214);
                $fpdf->SetTextColor(0, 0, 0);
                $fpdf->Cell(15, 7, strtoupper('ID'), 1, 0, 'C',1);
                $fpdf->Cell(63, 7, strtoupper('Nombre Cliente'), 1, 0, 'C',1);
                $fpdf->Cell(50, 7, strtoupper(utf8_decode('Cuenta Destino')), 1, 0, 'C',1);
                $fpdf->Cell(25, 7, strtoupper('Tipo'), 1, 0, 'C',1);
                $fpdf->Cell(33, 7, strtoupper('Monto'), 1, 0, 'C',1);
                $fpdf->Cell(20, 7, strtoupper('Moneda'), 1, 0, 'C',1);
                $fpdf->Cell(37, 7, strtoupper('Estatus'), 1, 0, 'C',1);
                $fpdf->Cell(30, 7, strtoupper('Fecha'), 1, 0, 'C',1);
                $fpdf->ln();
                $fpdf->SetFillColor(255, 255, 255);

                foreach ($externaGeneral as $trx){
                    $fpdf->Cell(15, 7, strtoupper('PT' . $trx->id), 1, 0, 'C',1);
                    $fpdf->Cell(63, 7, utf8_decode(strlen($contacts[$trx->trx_contact]->name) > 30 ? (substr($contacts[$trx->trx_contact]->name,0,30). '...'): ($contacts[$trx->trx_contact]->name)), 1, 0, 'C',1);
                    $fpdf->Cell(50, 7, utf8_decode($externals[$trx->trx_id]->bank_account_number), 1, 0, 'C',1);
                    $fpdf->Cell(25, 7, strtoupper(($externals[$trx->trx_id]->type == 'wire' ? 'wire': ($externals[$trx->trx_id]->type == 'wire_international'?'wire int': 'ach'))), 1, 0, 'C',1);
                    $fpdf->Cell(33, 7, strtoupper($externals[$trx->trx_id]->amount), 1, 0, 'C',1);
                    $fpdf->Cell(20, 7, strtoupper($trx->trx_currency), 1, 0, 'C',1);
                    $fpdf->Cell(37, 7, strtoupper(utf8_decode($this->getStateSpanish($externals[$trx->trx_id]->status))), 1, 0, 'C',1);
                    $fpdf->Cell(30, 7, strtoupper($externals[$trx->trx_id]->created_at), 1, 0, 'C',1);
                    $fpdf->ln();
                }

                //No estoy seguro de si puedo sacar estos datos
            }

            $fpdf->Output('', "Transfer Prime Trust request", true);

            }catch (\Exception $e){
            return '<h3>Ocurrio un error durante la generación del archivo</h3>';
        }
    }

    public function cryptoTransactionsView(){
        $title ='Reporte de Transferencias Cripto Prime Trust';
        $route = 'Prime_trust.crypto.reporte.tranferences.report';
        return view('mods.PrimeTrust.transfer.form_reporte_rango_fechas',compact('title','route'));
    }

    public function cryptoTransactionsFromRange(Request $request){
        try{
            $desde = Carbon::createFromFormat('d-m-Y',$request->desde)->format('Y-m-d 00:00:00');
            $hasta = Carbon::createFromFormat('d-m-Y',$request->hasta)->format('Y-m-d 23:59:59');

            $trxs = prime_trust_assets_trasactions::where('created_at','>=',$desde)->where('created_at','<=',$hasta)->orderBy('created_at','ASC')->get();
            $fpdf = new Fpdf();

            $font = 'Arial';
            $h = 4;

            $fpdf->AddPage('l');
            $fpdf->SetAutoPageBreak(true,30);
            $fpdf->SetMargins(12, 12);

            $fpdf->Image(public_path('img/logo.png'), 5, 10, 100);

            $fpdf->SetFont($font, 'B', 8);
            $fpdf->setY(10);
            $fpdf->Cell(0, 10, Carbon::now()->format('d-m-Y h:i a'), 0, 0, 'R');

            $fpdf->setY(35);
            $fpdf->SetFillColor(8, 54, 103);
            $fpdf->SetTextColor(255, 255, 255);

            $fpdf->SetFont($font, 'B', 15);
            $fpdf->Cell(0, 7, strtoupper('Reporte de movimientos desde '). $request->desde . ' hasta ' .$request->hasta, 0, 0, 'C', 1);


            //Se tienen 5 tipos de transacciones, en caso de tener deposito, guardo en el array el id del especifico para buscarlo
            $depositoGeneral = [];
                $depositoEsp = [];
            $internaGeneral = [];
            $externaGeneral = [];
                $externaEsp =[];
            $trade = [];
            $tradeEsp = [];

            $idContacts = [];

            foreach ($trxs as $trx){
                //Hago un array con los ids de los contactos para buscarlos
                if (!in_array($trx->trx_contact,$idContacts))
                    array_push($idContacts,$trx->trx_quotes_contact);

                switch ($trx->trx_quotes_type){
                    case 1:
                        array_push($depositoGeneral,$trx);
                        array_push($depositoEsp,$trx->trx_quotes_id);
                        break;
                    case 2:
                        array_push($internaGeneral,$trx);
                        if (!in_array($trx->trx_receptor_contact_id,$idContacts))
                            array_push($idContacts,$trx->trx_receptor_contact_id);
                        break;
                    case 3:
                        array_push($externaGeneral,$trx);
                        array_push($externaEsp,$trx->trx_quotes_id);
                        break;
                    case 4:
                    case 5:
                        array_push($trade,$trx);
                        array_push($tradeEsp,$trx->trx_quotes_id);
                        break;
                }
            }

            $contacts = prime_trust_contacts::select()->whereIn('contact_id',$idContacts)->get()->keyBy('contact_id');

            if (count($depositoGeneral) > 0){
                $deposits = prime_trust_asset_deposit_trasaction::whereIn('id',$depositoEsp)->get()->keyBy('id');

                if (!isset($deposits))
                    throw new \Exception('Error con la cantidad de depositos en tabla especifica');

                $fpdf->setY(45);
                $fpdf->SetFont($font, 'B', 12);
                $fpdf->SetFillColor(47, 81, 86);
                $fpdf->SetTextColor(255, 255, 255);
                $fpdf->Cell(0, 7, utf8_decode('DEPOSITO'),1,0,'C',1);
                $fpdf->SetFont($font, 'B', 8);
                $fpdf->ln();
                $fpdf->SetFillColor(218, 218, 214);
                $fpdf->SetTextColor(0, 0, 0);
                $fpdf->Cell(15, 7, strtoupper('ID'), 1, 0, 'C',1);
                $fpdf->Cell(60, 7, strtoupper('Nombre Cliente'), 1, 0, 'C',1);
                $fpdf->Cell(36, 7, strtoupper(utf8_decode('Número de cuenta')), 1, 0, 'C',1);
                $fpdf->Cell(40, 7, strtoupper('Monto'), 1, 0, 'C',1);
                $fpdf->Cell(20, 7, strtoupper('Cripto'), 1, 0, 'C',1);
                $fpdf->Cell(40, 7, strtoupper('Estatus'), 1, 0, 'C',1);
                $fpdf->Cell(30, 7, strtoupper('Fecha'), 1, 0, 'C',1);
                $fpdf->ln();
                $fpdf->SetFillColor(255, 255, 255);

                foreach ($depositoGeneral as $trx){
                    $fpdf->Cell(15, 7, strtoupper('PTA' . $trx->id), 1, 0, 'C',1);
                    $fpdf->Cell(60, 7, utf8_decode(strlen($contacts[$trx->trx_quotes_contact]->name) > 30 ? (substr($contacts[$trx->trx_quotes_contact]->name,0,30). '...'): ($contacts[$trx->trx_quotes_contact]->name)), 1, 0, 'C',1);
                    $fpdf->Cell(36, 7, utf8_decode($contacts[$trx->trx_quotes_contact]->account_number), 1, 0, 'C',1);
                    $fpdf->Cell(40, 7, number_format($trx->trx_quotes_amount,8,'.',","), 1, 0, 'C',1);
                    $fpdf->Cell(20, 7, strtoupper($trx->trx_quotes_asset_type), 1, 0, 'C',1);
                    $fpdf->Cell(40, 7, strtoupper(utf8_decode($this->getStateSpanish($deposits[$trx->trx_quotes_id]->status))), 1, 0, 'C',1);
                    $fpdf->Cell(30, 7, strtoupper($deposits[$trx->trx_quotes_id]->created_at), 1, 0, 'C',1);
                    $fpdf->ln();
                }
                if (count($externaGeneral) > 0 || count($internaGeneral) > 0 || count($trade) > 0 ){
                    $fpdf->AddPage('l');
                }

            }

            if (count($internaGeneral) > 0){

                if (count($depositoGeneral) == 0) {
                    $fpdf->setY(45);
                }

                $fpdf->SetFont($font, 'B', 12);
                $fpdf->SetFillColor(40, 81, 86);
                $fpdf->SetTextColor(255, 255, 255);
                $fpdf->Cell(0, 7, utf8_decode('INTERNA'),1,0,'C',1);
                $fpdf->ln();
                $fpdf->SetFont($font, 'B', 8);
                $fpdf->SetFillColor(218, 218, 214);
                $fpdf->SetTextColor(0, 0, 0);
                $fpdf->Cell(15, 7, strtoupper('ID'), 1, 0, 'C',1);
                $fpdf->Cell(63, 7, strtoupper('Nombre Cliente Emisor'), 1, 0, 'C',1);
                $fpdf->Cell(63, 7, strtoupper('Nombre Cliente Receptor'), 1, 0, 'C',1);
                $fpdf->Cell(37, 7, strtoupper('Monto'), 1, 0, 'C',1);
                $fpdf->Cell(35, 7, strtoupper('Cripto'), 1, 0, 'C',1);
                $fpdf->Cell(30, 7, strtoupper('Estatus'), 1, 0, 'C',1);
                $fpdf->Cell(30, 7, strtoupper('Fecha'), 1, 0, 'C',1);
                $fpdf->ln();
                $fpdf->SetFillColor(255, 255, 255);
                foreach ($internaGeneral as $trx){
                    $fpdf->Cell(15, 7, strtoupper('PTA' . $trx->id), 1, 0, 'C',1);
                    $fpdf->Cell(63, 7, utf8_decode(strlen($contacts[$trx->trx_quotes_contact]->name) > 30 ? (substr($contacts[$trx->trx_quotes_contact]->name,0,30). '...'): ($contacts[$trx->trx_quotes_contact]->name)), 1, 0, 'C',1);
                    $fpdf->Cell(63, 7, utf8_decode(strlen($contacts[$trx->trx_receptor_contact_id]->name) > 30 ? (substr($contacts[$trx->trx_receptor_contact_id]->name,0,30). '...'): ($contacts[$trx->trx_receptor_contact_id]->name)), 1, 0, 'C',1);
                    $fpdf->Cell(37, 7, number_format($trx->trx_quotes_amount,8,'.',","), 1, 0, 'C',1);
                    $fpdf->Cell(35, 7, strtoupper($trx->trx_quotes_asset_type), 1, 0, 'C',1);
                    $fpdf->Cell(30, 7, strtoupper(utf8_decode($this->getStateSpanish($trx->trx_quotes_status))), 1, 0, 'C',1);
                    $fpdf->Cell(30, 7, strtoupper($trx->created_at), 1, 0, 'C',1);
                    $fpdf->ln();
                }

                if (count($externaGeneral) > 0 || count($trade) > 0 ){
                    $fpdf->AddPage('l');
                }
            }
            if (count($externaGeneral) > 0){

                if (count($depositoGeneral) == 0 && count($internaGeneral) == 0) {
                    $fpdf->setY(45);
                }

                $externals = prime_trust_asset_disbursement_trasaction::whereIn('id',$externaEsp)->get()->keyBy('id');

                if (!isset($externals))
                    throw new \Exception('Error con la cantidad de trans externas en tabla especifica');

                $fpdf->SetFont($font, 'B', 12);
                $fpdf->SetFillColor(40, 81, 86);
                $fpdf->SetTextColor(255, 255, 255);
                $fpdf->Cell(0, 7, utf8_decode('EXTERNA'),1,0,'C',1);
                $fpdf->SetFont($font, 'B', 8);
                $fpdf->ln();
                $fpdf->SetFillColor(218, 218, 214);
                $fpdf->SetTextColor(0, 0, 0);
                $fpdf->Cell(15, 7, strtoupper('ID'), 1, 0, 'C',1);
                $fpdf->Cell(63, 7, strtoupper('Nombre Cliente'), 1, 0, 'C',1);
                $fpdf->Cell(70, 7, strtoupper(utf8_decode('Wallet Destino')), 1, 0, 'C',1);
                $fpdf->Cell(43, 7, strtoupper('Monto'), 1, 0, 'C',1);
                $fpdf->Cell(20, 7, strtoupper('Moneda'), 1, 0, 'C',1);
                $fpdf->Cell(32, 7, strtoupper('Estatus'), 1, 0, 'C',1);
                $fpdf->Cell(30, 7, strtoupper('Fecha'), 1, 0, 'C',1);
                $fpdf->ln();
                $fpdf->SetFillColor(255, 255, 255);

                foreach ($externaGeneral as $trx){

                    $fpdf->Cell(15, 7, strtoupper('PT' . $trx->id), 1, 0, 'C',1);
                    $fpdf->Cell(63, 7, utf8_decode(strlen($contacts[$trx->trx_quotes_contact]->name) > 30 ? (substr($contacts[$trx->trx_quotes_contact]->name,0,30). '...'): ($contacts[$trx->trx_quotes_contact]->name)), 1, 0, 'C',1);
                    $fpdf->Cell(70, 7, utf8_decode($trx->trx_quotes_w_a), 1, 0, 'C',1);
                    $fpdf->Cell(43, 7, number_format($trx->trx_quotes_amount,8,'.',","), 1, 0, 'C',1);
                    $fpdf->Cell(20, 7, strtoupper($trx->trx_quotes_asset_type), 1, 0, 'C',1);
                    $fpdf->Cell(32, 7, strtoupper(utf8_decode($this->getStateSpanish($externals[$trx->trx_quotes_id]->status))), 1, 0, 'C',1);
                    $fpdf->Cell(30, 7, strtoupper($externals[$trx->trx_quotes_id]->created_at), 1, 0, 'C',1);
                    $fpdf->ln();
                }

                if (count($trade) > 0){
                    $fpdf->AddPage('l');
                }
            }
            if (count($trade) > 0 ){
                $trades= prime_trust_trade_trasaction::whereIn('id',$tradeEsp)->get()->keyBy('id');
                if (!isset($trades))
                    throw new \Exception('Error con la cantidad de trans externas en tabla especifica');

                $fpdf->SetFont($font, 'B', 12);
                $fpdf->SetFillColor(40, 81, 86);
                $fpdf->SetTextColor(255, 255, 255);
                $fpdf->Cell(0, 7, utf8_decode('TRADES'),1,0,'C',1);
                $fpdf->SetFont($font, 'B', 8);
                $fpdf->ln();
                $fpdf->SetFillColor(218, 218, 214);
                $fpdf->SetTextColor(0, 0, 0);
                $fpdf->Cell(15, 7, strtoupper('ID'), 1, 0, 'C',1);
                $fpdf->Cell(63, 7, strtoupper('Nombre Cliente'), 1, 0, 'C',1);
                $fpdf->Cell(17, 7, strtoupper(utf8_decode('Acción')), 1, 0, 'C',1);
                $fpdf->Cell(43, 7, strtoupper('Monto Cripto'), 1, 0, 'C',1);
                $fpdf->Cell(43, 7, strtoupper('Monto USD'), 1, 0, 'C',1);
                $fpdf->Cell(18, 7, strtoupper('Moneda'), 1, 0, 'C',1);
                $fpdf->Cell(44, 7, strtoupper('Estatus'), 1, 0, 'C',1);
                $fpdf->Cell(30, 7, strtoupper('Fecha'), 1, 0, 'C',1);
                $fpdf->ln();
                $fpdf->SetFillColor(255, 255, 255);

                foreach ($trade as $trx){
                    $fpdf->Cell(15, 7, strtoupper('PT' . $trx->id), 1, 0, 'C',1);
                    $fpdf->Cell(63, 7, utf8_decode(strlen($contacts[$trx->trx_quotes_contact]->name) > 30 ? (substr($contacts[$trx->trx_quotes_contact]->name,0,30). '...'): ($contacts[$trx->trx_quotes_contact]->name)), 1, 0, 'C',1);
                    $fpdf->Cell(17, 7, utf8_decode($trx->trx_quotes_type == 4 ? 'Compra':'Venta'), 1, 0, 'C',1);
                    $fpdf->Cell(43, 7, number_format($trades[$trx->trx_quotes_id]->amount,8,'.',","), 1, 0, 'C',1);
                    $fpdf->Cell(43, 7, number_format($trades[$trx->trx_quotes_id]->amount_usd,2,'.',","), 1, 0, 'C',1);
                    $fpdf->Cell(18, 7, strtoupper($trx->trx_quotes_asset_type), 1, 0, 'C',1);
                    $fpdf->Cell(44, 7, strtoupper(utf8_decode($this->getStateSpanish($trades[$trx->trx_quotes_id]->status))), 1, 0, 'C',1);
                    $fpdf->Cell(30, 7, strtoupper($trades[$trx->trx_quotes_id]->created_at), 1, 0, 'C',1);
                    $fpdf->ln();
                }
            }

            $fpdf->Output('', "Transfer Prime Trust request", true);

        }catch (\Exception $e){
            return '<h3>Ocurrio un error durante la generación del archivo</h3>';
        }
    }

    private function getStateSpanish($status){
        switch ($status){
            case 'confirmacion':
                return 'confirmación';
            case 'pending':
                return 'pendiente';
            case 'settled':
                return 'Ejecutada';
            case 'reversed':
                return 'Ejecutada';
            case 'cancelled':
                return 'Cancelada';
            case 'DENEGADO':
                return 'denegada';
            case 'executed_pending_settlement':
                return 'pendiente por ejecución';
            default:
                return $status;
        }
    }

    public function primeParameters(){
        $title = 'Contactos de Usuarios de Prime Trust';
        return view('mods.PrimeTrust.contactos.parametros.parametros', compact('title'));
    }

    public function primeParametersRecords(){
        try {

            $model = sys_parametros::where('prime_trust', 1);

            return Datatables::of($model)->make();

        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'message' => 'Error a la hora de busqueda de parametros']);
        }
    }

    public function primeParametersCreateView(){
        $title = 'Editar parametros de Prime Trust';
        $route= 'Prime_trust.parameters.store';
        $method='create';
        return view('mods.PrimeTrust.contactos.parametros.crearParametro', compact('title','route','method'));
    }

    public function primeParametersStore(Request $request){
        try{
            $parametro = new sys_parametros();
            $parametro->nombre = strtoupper($request->name);
            $parametro->prime_trust = 1;
            $parametro->valor = $request->value;
            $parametro->tipo = $request->type;
            $parametro->status = $request->status;
            $parametro->save();

            $this->crear_auditoria(0, 'Creacion de parametro de prime trust', 'NA');

            return response()->json(['ok' => true]);

        }catch (\Exception $e) {

            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre.' '. $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();

            $message= $e->getMessage();
            return view('mods.PrimeTrust.errorModal',compact('message'));
        }
    }

    public function primeParametersEditView($id){
        try{

            $parameter = sys_parametros::where('id',$id)->first();

            if (!isset($parameter))
                throw new \Exception('No se encontro el parametro seleccionado');

            $title = 'Editar de Usuarios de Prime Trust';
            $route= 'Prime_trust.parameters.edit.store';
            $method='edit';
            return view('mods.PrimeTrust.contactos.parametros.crearParametro', compact('title','route','method','id','parameter'));
        }catch (\Exception $e){

            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre.' '. $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();
            $message= $e->getMessage();
            return view('mods.PrimeTrust.errorModal',compact('message'));
        }
    }

    public function primeParametersEditStore(Request $request,$id){
        try{

            $parameter = sys_parametros::where('id',$id)->first();

            if (!isset($parameter))
                throw new \Exception('No se encontro el parametro seleccionado');

            $parameter->nombre = $request->name;
            $parameter->tipo = $request->type;
            $parameter->valor = $request->value;
            $parameter->status = $request->status;
            $parameter->save();

            $this->crear_auditoria(0, 'Edición del parametro '. $parameter->nombre, 'NA');

            return response()->json(['ok' => true]);

        }catch (\Exception $e){

            $user = Auth::user();
            $logs = new exception_logs();
            $logs->user_id = $user->id;
            $logs->user_name = $user->nombre.' '. $user->apellido;
            $logs->mensaje = $e->getMessage();
            $logs->linea = $e->getLine();
            $logs->archivo = $e->getFile();
            $logs->save();

            $message= $e->getMessage();
            return view('mods.PrimeTrust.errorModal',compact('message'));
        }
    }

    public function reporte_transacction_view(){
        try {

            $title = "RESUMEN DE TRANSACCIONES";
            return view('mods.PrimeTrust.form_reporte_transacction', compact('title'));

        }catch(\Exception $e){
            $array=[
                'linea'=>$e->getLine(),
                'archivo'=>$e->getFile(),
                'mensaje'=>$e->getMessage(),
            ];

            dd($array);

        }
    }


    public function reporte_transacction_pdf(Fpdf $fpdf, $status, $tipo, $desde, $hasta){

        try {


            $desde = Carbon::createFromFormat('d-m-Y', $desde);
            $desde->setTime(00, 00, 00);

            $hasta = Carbon::createFromFormat('d-m-Y', $hasta);
            $hasta->setTime(23, 59, 59);


            $font = 'Arial';
            $h = 4;
            $h1 = 6;
            $font_sm = 8;
            $font_bg = 14;
            $total = 0;
            $tran = 0;

            $fpdf->AddPage('l');
            $fpdf->SetAutoPageBreak(false);
            $fpdf->SetMargins(12, 12);

            $fpdf->Image(public_path('img/logo.png'), 5, 10, 100);

            $fpdf->SetFont($font, 'B', 8);
            $fpdf->setY(10);
            $fpdf->Cell(0, 10, Carbon::now()->format('d-m-Y h:i a'), 0, 0, 'R');

            $fpdf->setY(35);
            $fpdf->SetFillColor(8, 54, 103);
            $fpdf->SetTextColor(255, 255, 255);

            $fpdf->SetFont($font, 'B', 15);
            $fpdf->Cell(0, 7, strtoupper('RESUMEN DE TRANSFERENCIAS DESDE USD' ), 0, 0, 'C', 1);

            $fpdf->setY(45);
            $fpdf->SetFont($font, 'B', 8);
            $fpdf->SetFillColor(218, 218, 214);
            $fpdf->SetTextColor(0, 0, 0);
            $fpdf->Cell(40, 7, strtoupper('Id de Transaccion'), 1, 0, 'C',1);
            $fpdf->Cell(70, 7, strtoupper('Nombre Cliente'), 1, 0, 'C',1);
            $fpdf->Cell(40, 7, strtoupper('Numero de cuenta'), 1, 0, 'C',1);
            $fpdf->Cell(40, 7, strtoupper('Tipo'), 1, 0, 'C',1);
            $fpdf->Cell(30, 7, strtoupper('Monto'), 1, 0, 'C',1);
            $fpdf->Cell(0, 7, strtoupper('Estatus'), 1, 0, 'C',1);
            $fpdf->ln();

            switch ($tipo){
                case'INTERNA':

                    $trx = prime_trust_cash_internal_trasaction::where('trx_comision_id', null)
                        ->where('status', $status)
                        ->whereBetween('created_at', [$desde, $hasta])
                        ->get();
                    $ref = prime_trust_cash_trasaction::where('trx_type',2)->whereBetween('created_at', [$desde, $hasta])->where('trx_status', $status)->get()->keyBy('trx_id');

                    foreach($trx as $t){

                        $user =prime_trust_contacts::where('account_id', $t->from_account_id)->first();
                        $fpdf->Cell(40, 7, strtoupper($ref[$t->id]->id), 1, 0, 'C');
                        $fpdf->Cell(70, 7, strtoupper((isset($user->name)?$user->name:'')), 1, 0, 'C');
                        $fpdf->Cell(40, 7, strtoupper((isset($user->account_number)?$user->account_number:'')), 1, 0, 'C');
                        $fpdf->Cell(40, 7, strtoupper('INTERNA'), 1, 0, 'C');
                        $fpdf->Cell(30, 7, number_format($t->amount, 2), 1, 0, 'C');

                        switch ($status){
                            case'pending':
                                $fpdf->Cell(0, 7, strtoupper('PENDIENTE'), 1, 0, 'C');
                                break;

                            case'confirmacion':
                                $fpdf->Cell(0, 7, strtoupper('CONFIRMACION'), 1, 0, 'C');
                                break;
                            case'settled':
                                $fpdf->Cell(0, 7, strtoupper('ESTABLECIDA'), 1, 0, 'C');
                                break;
                            case'DENEGADO':
                                $fpdf->Cell(0, 7, strtoupper('DENEGADA'), 1, 0, 'C');
                                break;
                            case'reversed':
                                $fpdf->Cell(0, 7, strtoupper('REVERSADA'), 1, 0, 'C');
                                break;
                            case'cancelled':
                                $fpdf->Cell(0, 7, strtoupper('CANCELADA'), 1, 0, 'C');
                                break;
                            case'executed_pending_settlement':
                                $fpdf->Cell(0, 7, strtoupper('LIQUIDACION PENDIENTE'), 1, 0, 'C');
                                break;


                        }
                        $fpdf->ln();

                        if ($fpdf->GetY() >= 180){
                            $fpdf->AddPage('l');
                            $fpdf->SetAutoPageBreak(false);
                            $fpdf->SetMargins(12, 12);

                            $fpdf->Image(public_path('img/logo.png'), 5, 10, 100);

                            $fpdf->SetFont($font, 'B', 8);
                            $fpdf->setY(10);
                            $fpdf->Cell(0, 10, Carbon::now()->format('d-m-Y h:i a'), 0, 0, 'R');

                            $fpdf->setY(35);
                            $fpdf->SetFillColor(8, 54, 103);
                            $fpdf->SetTextColor(255, 255, 255);

                            $fpdf->SetFont($font, 'B', 15);
                            $fpdf->Cell(0, 7, strtoupper('RESUMEN DE TRANSFERENCIAS USD'), 0, 0, 'C', 1);

                            $fpdf->setY(45);
                            $fpdf->SetFont($font, 'B', 8);
                            $fpdf->SetFillColor(218, 218, 214);
                            $fpdf->SetTextColor(0, 0, 0);
                            $fpdf->Cell(40, 7, strtoupper('Id de Transaccion'), 1, 0, 'C',1);
                            $fpdf->Cell(70, 7, strtoupper('Nombre Cliente'), 1, 0, 'C',1);
                            $fpdf->Cell(40, 7, strtoupper('Numero de cuenta'), 1, 0, 'C',1);
                            $fpdf->Cell(40, 7, strtoupper('Tipo'), 1, 0, 'C',1);
                            $fpdf->Cell(30, 7, strtoupper('Monto'), 1, 0, 'C',1);
                            $fpdf->Cell(0, 7, strtoupper('Estatus'), 1, 0, 'C',1);
                            $fpdf->ln();

                        }

                        $total = $total + $t->amount;
                        $tran =  $tran+1;


                    }


                    $fpdf->Cell(150, 8, '', 0, 0, 'C', 0);
                    $fpdf->Cell(40, 8, utf8_decode('Monto Total:'), 1, 0, 'R', 0);
                    $fpdf->Cell(30, 8, utf8_decode(number_format($total, 2)), 1, 0, 'C', 0);
                    $fpdf->Ln();
                    $fpdf->Cell(150, 8, '', 0, 0, 'C', 0);
                    $fpdf->Cell(40, 8, utf8_decode('Cantidad de Transferencias:'), 1, 0, 'R', 0);
                    $fpdf->Cell(30, 8, $tran, 1, 0, 'C', 0);
                    $fpdf->ln();




                    $fpdf->Output('', "RESUMEN DE TRANSACCIONES", true);

                    break;

                case'EXTERNA':

                    $ref = prime_trust_cash_trasaction::where('trx_type',3)->whereBetween('created_at', [$desde, $hasta])->where('trx_status', $status)->get()->keyBy('trx_id');

                    $trx = prime_trust_external_trasaction::where('status', $status)
                        ->whereBetween('created_at', [$desde, $hasta])
                        ->get();



                    foreach($trx as $t){

                        $user = prime_trust_contacts::where('contact_id', $t->contact_id)->first();
                        $fpdf->Cell(40, 7, strtoupper($ref[$t->id]->id), 1, 0, 'C');
                        $fpdf->Cell(70, 7, strtoupper((isset($user->name)?$user->name:'')), 1, 0, 'C');
                        $fpdf->Cell(40, 7, strtoupper((isset($user->account_number)?$user->account_number:'')), 1, 0, 'C');
                        $fpdf->Cell(40, 7, strtoupper('EXTERNA'), 1, 0, 'C');
                        $fpdf->Cell(30, 7, number_format($t->amount, 2), 1, 0, 'C');

                        switch ($status){
                            case'pending':
                                $fpdf->Cell(0, 7, strtoupper('PENDIENTE'), 1, 0, 'C');
                                break;

                            case'confirmacion':
                                $fpdf->Cell(0, 7, strtoupper('CONFIRMACION'), 1, 0, 'C');
                                break;
                            case'settled':
                                $fpdf->Cell(0, 7, strtoupper('ESTABLECIDA'), 1, 0, 'C');
                                break;
                            case'reversed':
                                $fpdf->Cell(0, 7, strtoupper('REVERSADA'), 1, 0, 'C');
                                break;
                            case'cancelled':
                                $fpdf->Cell(0, 7, strtoupper('CANCELADA'), 1, 0, 'C');
                                break;
                            case'DENEGADO':
                                $fpdf->Cell(0, 7, strtoupper('DENEGADA'), 1, 0, 'C');
                                break;
                            case'executed_pending_settlement':
                                $fpdf->Cell(0, 7, strtoupper('LIQUIDACION PENDIENTE'), 1, 0, 'C');
                                break;


                        }
                        $fpdf->ln();

                        if ($fpdf->GetY() >= 180){
                            $fpdf->AddPage('l');
                            $fpdf->SetAutoPageBreak(false);
                            $fpdf->SetMargins(12, 12);

                            $fpdf->Image(public_path('img/logo.png'), 5, 10, 100);

                            $fpdf->SetFont($font, 'B', 8);
                            $fpdf->setY(10);
                            $fpdf->Cell(0, 10, Carbon::now()->format('d-m-Y h:i a'), 0, 0, 'R');

                            $fpdf->setY(35);
                            $fpdf->SetFillColor(8, 54, 103);
                            $fpdf->SetTextColor(255, 255, 255);

                            $fpdf->SetFont($font, 'B', 15);
                            $fpdf->Cell(0, 7, strtoupper('RESUMEN DE TRANSFERENCIAS USD'), 0, 0, 'C', 1);

                            $fpdf->setY(45);
                            $fpdf->SetFont($font, 'B', 8);
                            $fpdf->SetFillColor(218, 218, 214);
                            $fpdf->SetTextColor(0, 0, 0);
                            $fpdf->Cell(40, 7, strtoupper('Id de Transaccion'), 1, 0, 'C',1);
                            $fpdf->Cell(70, 7, strtoupper('Nombre Cliente'), 1, 0, 'C',1);
                            $fpdf->Cell(40, 7, strtoupper('Numero de cuenta'), 1, 0, 'C',1);
                            $fpdf->Cell(40, 7, strtoupper('Tipo'), 1, 0, 'C',1);
                            $fpdf->Cell(30, 7, strtoupper('Monto'), 1, 0, 'C',1);
                            $fpdf->Cell(0, 7, strtoupper('Estatus'), 1, 0, 'C',1);
                            $fpdf->ln();

                        }

                        $total = $total + $t->amount;
                        $tran =  $tran+1;


                    }

                    $fpdf->Cell(150, 8, '', 0, 0, 'C', 0);
                    $fpdf->Cell(40, 8, utf8_decode('Monto Total:'), 1, 0, 'R', 0);
                    $fpdf->Cell(30, 8, utf8_decode(number_format($total, 2)), 1, 0, 'C', 0);
                    $fpdf->Ln();
                    $fpdf->Cell(150, 8, '', 0, 0, 'C', 0);
                    $fpdf->Cell(40, 8, utf8_decode('Cantidad de Transferencias:'), 1, 0, 'R', 0);
                    $fpdf->Cell(30, 8, $tran, 1, 0, 'C', 0);
                    $fpdf->ln();




                    $fpdf->Output('', "RESUMEN DE TRANSACCIONES", true);
                    break;

                case'DEPOSITOS':

                    $ref = prime_trust_cash_trasaction::where('trx_type',1)->whereBetween('created_at', [$desde, $hasta])->where('trx_status', $status)->get()->keyBy('trx_id');
                    $trx = prime_trust_deposit_trasaction::where('status', $status)
                        ->whereBetween('created_at', [$desde, $hasta])
                        ->get();

                    foreach($trx as $t){

                        $user = prime_trust_contacts::where('account_id', $t->account_id)->first();
                        $fpdf->Cell(40, 7, strtoupper($ref[$t->id]->id), 1, 0, 'C');
                        $fpdf->Cell(50, 7, strtoupper((isset($user->name)?$user->name:'')), 1, 0, 'C');
                        $fpdf->Cell(40, 7, strtoupper((isset($user->account_number)?$user->account_number:'')), 1, 0, 'C');
                        $fpdf->Cell(40, 7, strtoupper('DEPOSITO'), 1, 0, 'C');
                        $fpdf->Cell(60, 7, number_format($t->amount, 2), 1, 0, 'C');

                        switch ($status){
                            case'pending':
                                $fpdf->Cell(0, 7, strtoupper('PENDIENTE'), 1, 0, 'C');
                                break;

                            case'confirmacion':
                                $fpdf->Cell(0, 7, strtoupper('CONFIRMACION'), 1, 0, 'C');
                                break;
                            case'settled':
                                $fpdf->Cell(0, 7, strtoupper('ESTABLECIDA'), 1, 0, 'C');
                                break;
                            case'reversed':
                                $fpdf->Cell(0, 7, strtoupper('REVERSADA'), 1, 0, 'C');
                                break;
                            case'cancelled':
                                $fpdf->Cell(0, 7, strtoupper('CANCELADA'), 1, 0, 'C');
                                break;
                            case'DENEGADO':
                                $fpdf->Cell(0, 7, strtoupper('DENEGADA'), 1, 0, 'C');
                                break;
                            case'executed_pending_settlement':
                                $fpdf->Cell(0, 7, strtoupper('LIQUIDACION PENDIENTE'), 1, 0, 'C');
                                break;


                        }
                        $fpdf->ln();

                        if ($fpdf->GetY() >= 180){
                            $fpdf->AddPage('l');
                            $fpdf->SetAutoPageBreak(false);
                            $fpdf->SetMargins(12, 12);

                            $fpdf->Image(public_path('img/logo.png'), 5, 10, 100);

                            $fpdf->SetFont($font, 'B', 8);
                            $fpdf->setY(10);
                            $fpdf->Cell(0, 10, Carbon::now()->format('d-m-Y h:i a'), 0, 0, 'R');

                            $fpdf->setY(35);
                            $fpdf->SetFillColor(8, 54, 103);
                            $fpdf->SetTextColor(255, 255, 255);

                            $fpdf->SetFont($font, 'B', 15);
                            $fpdf->Cell(0, 7, strtoupper('RESUMEN DE TRANSFERENCIAS USD'), 0, 0, 'C', 1);

                            $fpdf->setY(45);
                            $fpdf->SetFont($font, 'B', 8);
                            $fpdf->SetFillColor(218, 218, 214);
                            $fpdf->SetTextColor(0, 0, 0);
                            $fpdf->Cell(40, 7, strtoupper('Id de Transaccion'), 1, 0, 'C',1);
                            $fpdf->Cell(70, 7, strtoupper('Nombre Cliente'), 1, 0, 'C',1);
                            $fpdf->Cell(40, 7, strtoupper('Numero de cuenta'), 1, 0, 'C',1);
                            $fpdf->Cell(40, 7, strtoupper('Tipo'), 1, 0, 'C',1);
                            $fpdf->Cell(30, 7, strtoupper('Monto'), 1, 0, 'C',1);
                            $fpdf->Cell(0, 7, strtoupper('Estatus'), 1, 0, 'C',1);
                            $fpdf->ln();

                        }

                        $total = $total + $t->amount;
                        $tran =  $tran+1;


                    }


                    $fpdf->Cell(150, 8, '', 0, 0, 'C', 0);
                    $fpdf->Cell(40, 8, utf8_decode('Monto Total:'), 1, 0, 'R', 0);
                    $fpdf->Cell(30, 8, utf8_decode(number_format($total, 2)), 1, 0, 'C', 0);
                    $fpdf->Ln();
                    $fpdf->Cell(150, 8, '', 0, 0, 'C', 0);
                    $fpdf->Cell(40, 8, utf8_decode('Cantidad de Transferencias:'), 1, 0, 'R', 0);
                    $fpdf->Cell(30, 8, $tran, 1, 0, 'C', 0);
                    $fpdf->ln();


                    $fpdf->Output('', "RESUMEN DE TRANSACCIONES", true);
                    break;

                case'COMISION':

                    $ref = prime_trust_cash_trasaction::where('trx_type',2)->whereBetween('created_at', [$desde, $hasta])->where('trx_status', $status)->get()->keyBy('trx_id');

                    $trx = prime_trust_cash_internal_trasaction::where('trx_comision_id', '!=',null)
                        ->where('status', $status)
                        ->whereBetween('created_at', [$desde, $hasta])
                        ->get();

                    foreach($trx as $t){

                        $user = prime_trust_contacts::where('account_id', $t->from_account_id)->first();
                        $fpdf->Cell(40, 7, strtoupper($ref[$t->id]->id), 1, 0, 'C');
                        $fpdf->Cell(70, 7, strtoupper((isset($user->name)?$user->name:'')), 1, 0, 'C');
                        $fpdf->Cell(40, 7, strtoupper((isset($user->account_number)?$user->account_number:'')), 1, 0, 'C');
                        $fpdf->Cell(40, 7, strtoupper('COMISION'), 1, 0, 'C');
                        $fpdf->Cell(30, 7,number_format($t->amount, 2), 1, 0, 'C');

                        switch ($status){
                            case'pending':
                                $fpdf->Cell(0, 7, strtoupper('PENDIENTE'), 1, 0, 'C');
                                break;

                            case'confirmacion':
                                $fpdf->Cell(0, 7, strtoupper('CONFIRMACION'), 1, 0, 'C');
                                break;
                            case'settled':
                                $fpdf->Cell(0, 7, strtoupper('ESTABLECIDA'), 1, 0, 'C');
                                break;
                            case'DENEGADO':
                                $fpdf->Cell(0, 7, strtoupper('DENEGADA'), 1, 0, 'C');
                                break;
                            case'reversed':
                                $fpdf->Cell(0, 7, strtoupper('REVERSADA'), 1, 0, 'C');
                                break;
                            case'cancelled':
                                $fpdf->Cell(0, 7, strtoupper('CANCELADA'), 1, 0, 'C');
                                break;
                            case'executed_pending_settlement':
                                $fpdf->Cell(0, 7, strtoupper('LIQUIDACION PENDIENTE'), 1, 0, 'C');
                                break;



                        }
                        $fpdf->ln();

                        if ($fpdf->GetY() >= 180){
                            $fpdf->AddPage('l');
                            $fpdf->SetAutoPageBreak(false);
                            $fpdf->SetMargins(12, 12);

                            $fpdf->Image(public_path('img/logo.png'), 5, 10, 100);

                            $fpdf->SetFont($font, 'B', 8);
                            $fpdf->setY(10);
                            $fpdf->Cell(0, 10, Carbon::now()->format('d-m-Y h:i a'), 0, 0, 'R');

                            $fpdf->setY(35);
                            $fpdf->SetFillColor(8, 54, 103);
                            $fpdf->SetTextColor(255, 255, 255);

                            $fpdf->SetFont($font, 'B', 15);
                            $fpdf->Cell(0, 7, strtoupper('RESUMEN DE TRANSFERENCIAS USD'), 0, 0, 'C', 1);

                            $fpdf->setY(45);
                            $fpdf->SetFont($font, 'B', 8);
                            $fpdf->SetFillColor(218, 218, 214);
                            $fpdf->SetTextColor(0, 0, 0);
                            $fpdf->Cell(40, 7, strtoupper('Id de transaccion'), 1, 0, 'C',1);
                            $fpdf->Cell(70, 7, strtoupper('Nombre Cliente'), 1, 0, 'C',1);
                            $fpdf->Cell(40, 7, strtoupper('Numero de cuenta'), 1, 0, 'C',1);
                            $fpdf->Cell(40, 7, strtoupper('Tipo'), 1, 0, 'C',1);
                            $fpdf->Cell(30, 7, strtoupper('Monto'), 1, 0, 'C',1);
                            $fpdf->Cell(0, 7, strtoupper('Estatus'), 1, 0, 'C',1);
                            $fpdf->ln();

                        }

                        $total = $total + $t->amount;
                        $tran =  $tran+1;


                    }


                    $fpdf->Cell(150, 8, '', 0, 0, 'C', 0);
                    $fpdf->Cell(40, 8, utf8_decode('Monto Total:'), 1, 0, 'R', 0);
                    $fpdf->Cell(30, 8, utf8_decode(number_format($total, 2)), 1, 0, 'C', 0);
                    $fpdf->Ln();
                    $fpdf->Cell(150, 8, '', 0, 0, 'C', 0);
                    $fpdf->Cell(40, 8, utf8_decode('Cantidad de Transferencias:'), 1, 0, 'R', 0);
                    $fpdf->Cell(30, 8, $tran, 1, 0, 'C', 0);
                    $fpdf->ln();


                    $fpdf->Output('', "RESUMEN DE TRANSACCIONES", true);
                    break;
                    break;

            }

//          dd( 'pdf',$tipo,$desde, $hasta);




        }catch(\Exception $e){
            $array=[
                'linea'=>$e->getLine(),
                'archivo'=>$e->getFile(),
                'mensaje'=>$e->getMessage(),
            ];

            dd($array);

        }

    }

    public function reporte_transacction_xls($status, $tipo, $desde, $hasta){

        try {

            $today = Carbon::now();
            $total = 0;
            $tran = 0;

            $data = [];
            $i = 0;

            $tmp = "";
            $tmp .= sprintf("<tr>");
            $tmp .= sprintf("<th>FECHA DE EMISION: </th>");
            $tmp .= sprintf("<th>$today</th>");
            $tmp .= sprintf("</tr>");

            $tmp .= sprintf("<tr>");
            $tmp .= sprintf("<th>RESUMEN DE TRANSACCIONES USD PERIODO: </th>");
            $tmp .= sprintf("<th>$desde</th>");
            $tmp .= sprintf("<th>$hasta</th>");
            $tmp .= sprintf("</tr>");

            $tmp .= sprintf("<tr>");
            $tmp .= sprintf("</tr>");

            $tmp .= sprintf("<tr>");
            $tmp .= sprintf("<th>Id de transaccion </th>");
            $tmp .= sprintf("<th>Nombre Cliente </th>");
            $tmp .= sprintf("<th>Numero de cuenta </th>");
            $tmp .= sprintf("<th>Tipo</th>");
            $tmp .= sprintf("<th>Monto</th>");
            $tmp .= sprintf("<th>Estatus</th>");
            $tmp .= sprintf("</tr>");

            $desde = Carbon::createFromFormat('d-m-Y', $desde);
            $desde->setTime(00, 00, 00);

            $hasta = Carbon::createFromFormat('d-m-Y', $hasta);
            $hasta->setTime(23, 59, 59);



            switch ($tipo){
                case'INTERNA':
                    $trx = prime_trust_cash_internal_trasaction::where('trx_comision_id', null)
                        ->where('status', $status)
                        ->whereBetween('created_at', [$desde, $hasta])
                        ->get();
                    foreach ($trx as $t){
                        $user = prime_trust_contacts::where('account_id', $t->from_account_id)->first();
                        $tmp .= sprintf("<tr>");
                        $tmp .= sprintf("<td>$t->id</td>");
                        $tmp .= sprintf("<td>".(isset($user->name)?$user->name:' ')."</td>");
                        $tmp .= sprintf("<td>".(isset($user->account_number)?"$user->account_number":' ')."</td>");
                        $tmp .= sprintf("<td>INTERNA</td>");
                        $tmp .= sprintf("<td>". number_format($t->amount, 2) ."</td>");
                        $tmp .= sprintf("<td>$t->status</td>");
                        $tmp .= sprintf("</tr>");

                        $total = $total + $t->amount;
                        $tran =  $tran+1;
                    }

                    $tmp .= sprintf("<tr>");
                    $tmp .= sprintf("<td></td>");
                    $tmp .= sprintf("<td></td>");
                    $tmp .= sprintf("<td></td>");
                    $tmp .= sprintf("<td>TOTAL DE TRANSACCIONES:</td>");
                    $tmp .= sprintf("<td>$tran</td>");
                    $tmp .= sprintf("<td></td>");
                    $tmp .= sprintf("</tr>");

                    $tmp .= sprintf("<tr>");
                    $tmp .= sprintf("<td></td>");
                    $tmp .= sprintf("<td></td>");
                    $tmp .= sprintf("<td></td>");
                    $tmp .= sprintf("<td>MONTO TOTAL:</td>");
                    $tmp .= sprintf("<td>". number_format($total, 2) ."</td>");
                    $tmp .= sprintf("<td></td>");
                    $tmp .= sprintf("</tr>");

                    header("Content-Type:   application/vnd.ms-excel; charset=utf-8");
                    header("Content-Disposition: attachment; filename=" . __('Resumen_trasferencias') . ".xls");  //File name extension was wrong
                    header("Expires: 0");
                    header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
                    header("Cache-Control: private", false);
                    echo "<table border='1'>$tmp</table>";
                    break;

                case'EXTERNA':
                    $trx = prime_trust_external_trasaction::where('status', $status)
                        ->whereBetween('created_at', [$desde, $hasta])
                        ->get();

                    foreach ($trx as $t){
                        $user = prime_trust_contacts::where('contact_id', $t->contact_id)->first();
                        $tmp .= sprintf("<tr>");
                        $tmp .= sprintf("<td>$t->id</td>");
                        $tmp .= sprintf("<td>".(isset($user->name)?$user->name:' ')."</td>");
                        $tmp .= sprintf("<td>".(isset($user->account_number)?"$user->account_number":' ')."</td>");
                        $tmp .= sprintf("<td>EXTERNA</td>");
                        $tmp .= sprintf("<td>". number_format($t->amount, 2) ."</td>");
                        $tmp .= sprintf("<td>$t->status</td>");
                        $tmp .= sprintf("</tr>");

                        $total = $total + $t->amount;
                        $tran =  $tran+1;
                    }

                    $tmp .= sprintf("<tr>");
                    $tmp .= sprintf("<td></td>");
                    $tmp .= sprintf("<td></td>");
                    $tmp .= sprintf("<td></td>");
                    $tmp .= sprintf("<td>TOTAL DE TRANSACCIONES:</td>");
                    $tmp .= sprintf("<td>$tran</td>");
                    $tmp .= sprintf("<td></td>");
                    $tmp .= sprintf("</tr>");

                    $tmp .= sprintf("<tr>");
                    $tmp .= sprintf("<td></td>");
                    $tmp .= sprintf("<td></td>");
                    $tmp .= sprintf("<td></td>");
                    $tmp .= sprintf("<td>MONTO TOTAL:</td>");
                    $tmp .= sprintf("<td>". number_format($total, 2) ."</td>");
                    $tmp .= sprintf("<td></td>");
                    $tmp .= sprintf("</tr>");

                    header("Content-Type:   application/vnd.ms-excel; charset=utf-8");
                    header("Content-Disposition: attachment; filename=" . __('Resumen_trasferencias') . ".xls");  //File name extension was wrong
                    header("Expires: 0");
                    header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
                    header("Cache-Control: private", false);
                    echo "<table border='1'>$tmp</table>";
                    break;

                case'DEPOSITOS':
                    $trx = prime_trust_deposit_trasaction::where('status', $status)
                        ->whereBetween('created_at', [$desde, $hasta])
                        ->get();

                    foreach ($trx as $t){
                        $user = prime_trust_contacts::where('contact_id', $t->contact_id)->first();
                        $tmp .= sprintf("<tr>");
                        $tmp .= sprintf("<td>$t->id</td>");
                        $tmp .= sprintf("<td>".(isset($user->name)?$user->name:' ')."</td>");
                        $tmp .= sprintf("<td>".(isset($user->account_number)?"$user->account_number":' ')."</td>");
                        $tmp .= sprintf("<td>DEPOSITO</td>");
                        $tmp .= sprintf("<td>". number_format($t->amount, 2) ."</td>");
                        $tmp .= sprintf("<td>$t->status</td>");
                        $tmp .= sprintf("</tr>");

                        $total = $total + $t->amount;
                        $tran =  $tran+1;
                    }


                    $tmp .= sprintf("<tr>");
                    $tmp .= sprintf("<td></td>");
                    $tmp .= sprintf("<td></td>");
                    $tmp .= sprintf("<td></td>");
                    $tmp .= sprintf("<td>TOTAL DE TRANSACCIONES:</td>");
                    $tmp .= sprintf("<td>$tran</td>");
                    $tmp .= sprintf("<td></td>");
                    $tmp .= sprintf("</tr>");

                    $tmp .= sprintf("<tr>");
                    $tmp .= sprintf("<td></td>");
                    $tmp .= sprintf("<td></td>");
                    $tmp .= sprintf("<td></td>");
                    $tmp .= sprintf("<td>MONTO TOTAL:</td>");
                    $tmp .= sprintf("<td>". number_format($total, 2) ."</td>");
                    $tmp .= sprintf("<td></td>");
                    $tmp .= sprintf("</tr>");

                    header("Content-Type:   application/vnd.ms-excel; charset=utf-8");
                    header("Content-Disposition: attachment; filename=" . __('Resumen_trasferencias') . ".xls");  //File name extension was wrong
                    header("Expires: 0");
                    header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
                    header("Cache-Control: private", false);
                    echo "<table border='1'>$tmp</table>";
                    break;

                case'COMISION':
                    $trx = prime_trust_cash_internal_trasaction::where('trx_comision_id', '!=',null)
                        ->where('status', $status)
                        ->whereBetween('created_at', [$desde, $hasta])
                        ->get();

                    foreach ($trx as $t){
                        $user = prime_trust_contacts::where('account_id', $t->from_account_id)->first();

                        $tmp .= sprintf("<tr>");
                        $tmp .= sprintf("<td>$t->id</td>");
                        $tmp .= sprintf("<td>".(isset($user->name)?$user->name:' ')."</td>");
                        $tmp .= sprintf("<td>".(isset($user->account_number)?"$user->account_number":' ')."</td>");
                        $tmp .= sprintf("<td>COMISION</td>");
                        $tmp .= sprintf("<td>". number_format($t->amount, 2) ."</td>");
                        $tmp .= sprintf("<td>$t->status</td>");
                        $tmp .= sprintf("</tr>");

                        $total = $total + $t->amount;
                        $tran =  $tran+1;
                    }

                    $tmp .= sprintf("<tr>");
                    $tmp .= sprintf("<td></td>");
                    $tmp .= sprintf("<td></td>");
                    $tmp .= sprintf("<td></td>");
                    $tmp .= sprintf("<td>TOTAL DE TRANSACCIONES:</td>");
                    $tmp .= sprintf("<td>$tran</td>");
                    $tmp .= sprintf("<td></td>");
                    $tmp .= sprintf("</tr>");

                    $tmp .= sprintf("<tr>");
                    $tmp .= sprintf("<td></td>");
                    $tmp .= sprintf("<td></td>");
                    $tmp .= sprintf("<td></td>");
                    $tmp .= sprintf("<td>MONTO TOTAL:</td>");
                    $tmp .= sprintf("<td>". number_format($total, 2) ."</td>");
                    $tmp .= sprintf("<td></td>");
                    $tmp .= sprintf("</tr>");


                    header("Content-Type:   application/vnd.ms-excel; charset=utf-8");
                    header("Content-Disposition: attachment; filename=" . __('Resumen_trasferencias') . ".xls");  //File name extension was wrong
                    header("Expires: 0");
                    header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
                    header("Cache-Control: private", false);
                    echo "<table border='1'>$tmp</table>";
                    break;

            }



        }catch(\Exception $e){
            $array=[
                'linea'=>$e->getLine(),
                'archivo'=>$e->getFile(),
                'mensaje'=>$e->getMessage(),
            ];

            dd($array);

        }

    }


    public function soportes_view($id)
    {
        $archivos = prime_trust_support_files::where('transactionId', $id)->get();
        $trx = prime_trust_cash_trasaction::find($id);
        $contact = prime_trust_contacts::where('contact_id',$trx->trx_contact)->first();
        if ($archivos != null) {
            return view('mods.PrimeTrust.transfer.frmSoportes', compact('id', 'archivos', 'contact'));
        } else {
            return view('mods.transferencias.modal_error');
        }
    }

    public function download_soporte($id)
    {
        ///uploads/' . $user->acceso_cod_cli . '/' . $request->input('transactionId'
    try{
        $archivo = prime_trust_support_files::find($id);
        $trx = prime_trust_cash_trasaction::where('id',$archivo->transactionId)->first();
        $contact = prime_trust_contacts::where('contact_id',$trx->trx_contact)->first();


        $file ="/var/www/html/ebanking/storage/uploads_primetrust/$contact->cpbn_cod_cli/$archivo->transactionId/$archivo->file";
        if (is_file($file))
        {
            return response()->download($file);
        }


    }catch (\Exception $e){

        $array = [
            'linea'=>$e->getLine(),
            'archivo'=>$e->getFile(),
            'mensaje'=>$e->getMessage(),
        ];
        dd($array);
    }

    }

    public function reporte_general_view(){

        try{

            $title = 'Reporte General de Transacciones';

            return view('mods.PrimeTrust.reporteGeneral', compact('title'));

        }catch (\Exception $e){

            $array = [
                'linea'=>$e->getLine(),
                'archivo'=>$e->getFile(),
                'mensaje'=>$e->getMessage(),
            ];
            dd($array);
        }

    }

    public function reporte_general(Fpdf $fpdf, $tipo, $desde, $hasta){
        try {


            $desde = Carbon::createFromFormat('d-m-Y', $desde);
            $desde->setTime(00, 00, 00);

            $hasta = Carbon::createFromFormat('d-m-Y', $hasta);
            $hasta->setTime(23, 59, 59);

            $deposito = prime_trust_cash_trasaction::where('trx_type',1)
                ->whereBetween('created_at', [$desde, $hasta])
                ->get();

            $trxI = prime_trust_cash_internal_trasaction::where('status', 'settled')
                ->whereBetween('created_at', [$desde, $hasta])
                ->get();

            $trxE = prime_trust_external_trasaction::where('status', 'settled')
                ->whereBetween('created_at', [$desde, $hasta])
                ->get();

            $crptoIn = prime_trust_asset_internal_trasaction::where('status', 'settled')
                ->whereBetween('created_at', [$desde, $hasta])
                ->get();

            $crptoEx = prime_trust_asset_disbursement_trasaction::where('status', 'settled')
                ->whereBetween('created_at', [$desde, $hasta])
                ->get();

            $trade = prime_trust_trade_trasaction::where('status', 'settled')
                ->whereBetween('created_at', [$desde, $hasta])
                ->get();


            $codigo = '';

            if(env('APP_ENV') == 'local'){
                $codigo = 5086193;
            }else{
                $codigo = 5086193;
            }



            if($tipo == 'pdf'){
                $font = 'Arial';
                $h = 4;
                $h1 = 6;
                $font_sm = 8;
                $font_bg = 14;
                $total = 0;
                $tran = 0;

                $fpdf->AddPage('l');
                $fpdf->SetAutoPageBreak(false);
                $fpdf->SetMargins(12, 12);

                $fpdf->Image(public_path('img/logo.png'), 5, 10, 100);

                $fpdf->SetFont($font, 'B', 8);
                $fpdf->setY(10);
                $fpdf->Cell(0, 10, Carbon::now()->format('d-m-Y h:i a'), 0, 0, 'R');

                $fpdf->setY(35);
                $fpdf->SetFillColor(8, 54, 103);
                $fpdf->SetTextColor(255, 255, 255);

                $fpdf->SetFont($font, 'B', 15);
                $fpdf->Cell(0, 7, strtoupper('Reporte General De movimientos Prime Trust' ), 0, 0, 'C', 1);

                $fpdf->setY(50);

                $fpdf->setY(50);
                $fpdf->Ln();
                $fpdf->SetTextColor(0, 0, 0);
                $fpdf->SetFont($font, 'B', 9);
                $fpdf->Cell(0, 7, strtoupper('DEPOSITO' ), 1, 0, 'C');
                $fpdf->Ln();
                $fpdf->SetTextColor(0, 0, 0);
                $fpdf->SetFillColor(218, 218, 214);
                $fpdf->SetFont($font, 'B', 9);
                $fpdf->Cell(40, 7, strtoupper('Fecha' ), 1, 0, 'C',1);
                $fpdf->Cell(80, 7, strtoupper('Cliente' ), 1, 0, 'C',1);
                $fpdf->Cell(80, 7, strtoupper('beneficiarion FInal' ), 1, 0, 'C',1);
                $fpdf->Cell(0, 7, strtoupper('monto' ), 1, 0, 'C',1);
                $fpdf->Ln();

                foreach ($deposito as $i){
                    $contacto1 = prime_trust_contacts::where('contact_id',$i->trx_contact)->first();
                    $contacto2 = prime_trust_contacts::where('contact_id', $i->trx_receptor_contact_id)->first();

                    $fpdf->Cell(40, 7, strtoupper($i->created_at ), 1, 0, 'C');
                    $fpdf->Cell(80, 7, strtoupper((isset($contacto1->name )?$contacto1->name :'')), 1, 0, 'C');
                    $fpdf->Cell(80, 7, strtoupper((isset($contacto2->name)?$contacto2->name:'') ), 1, 0, 'C');
                    $fpdf->Cell(0, 7, strtoupper('+' . number_format($i->trx_amount, 2) ), 1, 0, 'C');
                    $fpdf->Ln();

                    if ($fpdf->GetY() >= 180){
                        $fpdf->AddPage('l');
                        $fpdf->SetAutoPageBreak(false);
                        $fpdf->SetMargins(12, 12);

                        $fpdf->Image(public_path('img/logo.png'), 5, 10, 100);

                        $fpdf->SetFont($font, 'B', 8);
                        $fpdf->setY(10);
                        $fpdf->Cell(0, 10, Carbon::now()->format('d-m-Y h:i a'), 0, 0, 'R');

                        $fpdf->setY(35);
                        $fpdf->SetFillColor(8, 54, 103);
                        $fpdf->SetTextColor(255, 255, 255);

                        $fpdf->SetFont($font, 'B', 15);
                        $fpdf->Cell(0, 7, strtoupper('RESUMEN DE TRANSFERENCIAS USD'), 0, 0, 'C', 1);

                        $fpdf->setY(45);
                        $fpdf->SetFont($font, 'B', 8);
                        $fpdf->SetFillColor(218, 218, 214);
                        $fpdf->SetTextColor(0, 0, 0);

                        $fpdf->SetFont($font, 'B', 9);
                        $fpdf->Cell(40, 7, strtoupper('Fecha' ), 1, 0, 'C',1);
                        $fpdf->Cell(80, 7, strtoupper('Cliente' ), 1, 0, 'C',1);
                        $fpdf->Cell(80, 7, strtoupper('beneficiarion FInal' ), 1, 0, 'C',1);
                        $fpdf->Cell(0, 7, strtoupper('monto' ), 1, 0, 'C',1);
                        $fpdf->ln();

                    }

                }

                $fpdf->Ln();
                $fpdf->Cell(0, 7, strtoupper('INTERNA' ), 1, 0, 'C');
                $fpdf->Ln();

                $fpdf->SetTextColor(0, 0, 0);
                $fpdf->SetFillColor(218, 218, 214);
                $fpdf->SetFont($font, 'B', 9);
                $fpdf->Cell(40, 7, strtoupper('Fecha' ), 1, 0, 'C',1);
                $fpdf->Cell(80, 7, strtoupper('Cliente' ), 1, 0, 'C',1);
                $fpdf->Cell(80, 7, strtoupper('beneficiarion FInal' ), 1, 0, 'C',1);
                $fpdf->Cell(0, 7, strtoupper('monto' ), 1, 0, 'C',1);
                $fpdf->Ln();
                foreach ($trxI as $i){
                    $contacto1 = prime_trust_contacts::where('account_id',$i->from_account_id)->first();
                    $contacto2 = prime_trust_contacts::where('account_id', $i->to_account_id)->first();

                    $fpdf->Cell(40, 7, strtoupper($i->created_at ), 1, 0, 'C');
                    $fpdf->Cell(80, 7, strtoupper((isset($contacto1->name )?$contacto1->name :'')), 1, 0, 'C');
                    $fpdf->Cell(80, 7, strtoupper((isset($contacto2->name)?$contacto2->name:'') ), 1, 0, 'C');
                    $fpdf->Cell(0, 7, strtoupper('-' . number_format($i->amount, 2) ), 1, 0, 'C');
                    $fpdf->ln();


                    if ($fpdf->GetY() >= 180){
                        $fpdf->AddPage('l');
                        $fpdf->SetAutoPageBreak(false);
                        $fpdf->SetMargins(12, 12);

                        $fpdf->Image(public_path('img/logo.png'), 5, 10, 100);

                        $fpdf->SetFont($font, 'B', 8);
                        $fpdf->setY(10);
                        $fpdf->Cell(0, 10, Carbon::now()->format('d-m-Y h:i a'), 0, 0, 'R');

                        $fpdf->setY(35);
                        $fpdf->SetFillColor(8, 54, 103);
                        $fpdf->SetTextColor(255, 255, 255);

                        $fpdf->SetFont($font, 'B', 15);
                        $fpdf->Cell(0, 7, strtoupper('RESUMEN DE TRANSFERENCIAS USD'), 0, 0, 'C', 1);

                        $fpdf->setY(45);
                        $fpdf->SetFont($font, 'B', 8);
                        $fpdf->SetFillColor(218, 218, 214);
                        $fpdf->SetTextColor(0, 0, 0);

                        $fpdf->SetFont($font, 'B', 9);
                        $fpdf->Cell(40, 7, strtoupper('Fecha' ), 1, 0, 'C',1);
                        $fpdf->Cell(80, 7, strtoupper('Cliente' ), 1, 0, 'C',1);
                        $fpdf->Cell(80, 7, strtoupper('beneficiarion FInal' ), 1, 0, 'C',1);
                        $fpdf->Cell(0, 7, strtoupper('monto' ), 1, 0, 'C',1);
                        $fpdf->ln();

                    }

                }


                $fpdf->Output('', "RESUMEN DE TRANSACCIONES", true);

            }else{

                $today = Carbon::now();
                $total = 0;
                $tran = 0;

                $data = [];
                $i = 0;

                $tmp = "";
                $tmp .= sprintf("<tr>");
                $tmp .= sprintf("<th>FECHA DE EMISION: </th>");
                $tmp .= sprintf("<th>$today</th>");
                $tmp .= sprintf("</tr>");

                $tmp .= sprintf("<tr>");
                $tmp .= sprintf("<th>RESUMEN DE TRANSACCIONES USD PERIODO: </th>");
                $tmp .= sprintf("<th>$desde</th>");
                $tmp .= sprintf("<th>$hasta</th>");
                $tmp .= sprintf("</tr>");

                $tmp .= sprintf("<tr>");
                $tmp .= sprintf("</tr>");



                $tmp .= sprintf("<tr>");
                $tmp .= sprintf("<th>Fecha</th>");
                $tmp .= sprintf("<th>Nombre Cliente </th>");
                $tmp .= sprintf("<th>Beneficiario Final </th>");
                $tmp .= sprintf("<th>Moneda </th>");
                $tmp .= sprintf("<th>Monto</th>");
                $tmp .= sprintf("</tr>");


                foreach ($deposito as $t){
                    $contacto1 = prime_trust_contacts::where('contact_id',$t->trx_contact)->first();
                    $contacto2 = prime_trust_contacts::where('contact_id', $t->trx_receptor_contact_id)->first();

                    $tmp .= sprintf("<tr>");
                    $tmp .= sprintf("<td>$t->created_at</td>");
                    $tmp .= sprintf("<td>".(isset($contacto1->name)?$contacto1->name:' ')."</td>");
                    $tmp .= sprintf("<td>".(isset($contacto2->name)?"$contacto2->name":' ')."</td>");
                    $tmp .= sprintf("<td>USD</td>");
                    $tmp .= sprintf("<td> +". number_format($t->trx_amount, 2) ."</td>");
                    $tmp .= sprintf("<td>DEPOSITO</td>");
                    $tmp .= sprintf("</tr>");

                    $total = $total + $t->amount;
                    $tran =  $tran+1;

                }


                foreach ($trxI as $t){
                    $contacto1 = prime_trust_contacts::where('account_id',$t->from_account_id)->first();
                    $contacto2 = prime_trust_contacts::where('account_id', $t->to_account_id)->first();

                     if(isset($contacto1) && isset($contacto2)){

                         $tmp .= sprintf("<tr>");
                         $tmp .= sprintf("<td>$t->created_at</td>");
                         $tmp .= sprintf("<td>".(isset($contacto1->name)?$contacto1->name:' ')."</td>");
                         $tmp .= sprintf("<td>".(isset($contacto2->name)?"$contacto2->name":' ')."</td>");
                         $tmp .= sprintf("<td>USD</td>");
                         $tmp .= sprintf("<td> -". number_format($t->amount, 2) ."</td>");
                         $tmp .= sprintf("<td>INTERNA</td>");
                         $tmp .= sprintf("</tr>");

                         $tmp .= sprintf("<tr>");
                         $tmp .= sprintf("<td>$t->created_at</td>");
                         $tmp .= sprintf("<td>".(isset($contacto2->name)?"$contacto2->name":' ')."</td>");
                         $tmp .= sprintf("<td>".(isset($contacto1->name)?$contacto1->name:' ')."</td>");
                         $tmp .= sprintf("<td>USD</td>");
                         $tmp .= sprintf("<td> +". number_format($t->amount, 2) ."</td>");
                         $tmp .= sprintf("<td>INTERNA</td>");
                         $tmp .= sprintf("</tr>");


                     }

                     if( !isset($contacto1) && isset($contacto2)){

                         $tmp .= sprintf("<tr>");
                         $tmp .= sprintf("<td>$t->created_at</td>");
                         $tmp .= sprintf("<td>".(isset($contacto1->name)?$contacto1->name:' ')."</td>");
                         $tmp .= sprintf("<td>".(isset($contacto2->name)?"$contacto2->name":' ')."</td>");
                         $tmp .= sprintf("<td>USD</td>");
                         $tmp .= sprintf("<td> +". number_format($t->amount, 2) ."</td>");
                         $tmp .= sprintf("<td>INTERNA</td>");
                         $tmp .= sprintf("</tr>");


                     }

                    if( isset($contacto1) && !isset($contacto2)){

                        $tmp .= sprintf("<tr>");
                        $tmp .= sprintf("<td>$t->created_at</td>");
                        $tmp .= sprintf("<td>".(isset($contacto1->name)?$contacto1->name:' ')."</td>");
                        $tmp .= sprintf("<td>".(isset($contacto2->name)?"$contacto2->name":' ')."</td>");
                        $tmp .= sprintf("<td>USD</td>");
                        $tmp .= sprintf("<td> -". number_format($t->amount, 2) ."</td>");
                        $tmp .= sprintf("<td>INTERNA</td>");
                        $tmp .= sprintf("</tr>");


                    }


//
//                    $tmp .= sprintf("<tr>");
//                    $tmp .= sprintf("<td>$t->created_at</td>");
//                    $tmp .= sprintf("<td>".(isset($contacto1->name)?$contacto1->name:' ')."</td>");
//                    $tmp .= sprintf("<td>".(isset($contacto2->name)?"$contacto2->name":' ')."</td>");
//                    $tmp .= sprintf("<td>USD</td>");
//                    if (is_null($contacto1) && $contacto2->cpbn_cod_cli == $codigo || !isset($contacto1) && $contacto2->cpbn_cod_cli == $codigo){
//                        $tmp .= sprintf("<td> +". number_format($t->amount, 2) ."</td>");
//                    }else{
//                        $tmp .= sprintf("<td> -". number_format($t->amount, 2) ."</td>");
//                    }
//
////                    $tmp .= sprintf("<td> -". number_format($t->amount, 2) ."</td>");
//                    $tmp .= sprintf("<td>INTERNA</td>");
//                    $tmp .= sprintf("</tr>");
//
//                    if (isset($contacto1)){
//                        $tmp .= sprintf("<tr>");
//                        $tmp .= sprintf("<td>$t->created_at</td>");
//                        $tmp .= sprintf("<td>".(isset($contacto2->name)?"$contacto2->name":' ')."</td>");
//                        $tmp .= sprintf("<td>".(isset($contacto1->name)?$contacto1->name:' ')."</td>");
//                        $tmp .= sprintf("<td>USD</td>");
//                        $tmp .= sprintf("<td> +". number_format($t->amount, 2) ."</td>");
//                        $tmp .= sprintf("<td>INTERNA</td>");
//                        $tmp .= sprintf("</tr>");
//                    }
//

                    $total = $total + $t->amount;
                    $tran =  $tran+1;
                }


                foreach ($trxE as $t){
                    $contacto1 = prime_trust_contacts::where('contact_id',$t->contact_id)->first();

                    $tmp .= sprintf("<tr>");
                    $tmp .= sprintf("<td>$t->created_at</td>");
                    $tmp .= sprintf("<td>".(isset($contacto1->name)?$contacto1->name:' ')."</td>");
                    $tmp .= sprintf("<td>".(isset($t->bank_account_name)?"$t->bank_account_name":' ')."</td>");
                    $tmp .= sprintf("<td>USD</td>");
                    $tmp .= sprintf("<td> -". number_format($t->amount, 2) ."</td>");
                    $tmp .= sprintf("<td>EXTERNAS</td>");
                    $tmp .= sprintf("</tr>");

                    $total = $total + $t->amount;
                    $tran =  $tran+1;
                }



                foreach ($trade as $t){

                    $contacto1 = prime_trust_contacts::where('id',$t->contact_id)->first();

                    $tmp .= sprintf("<tr>");
                    $tmp .= sprintf("<td>$t->created_at</td>");
                    $tmp .= sprintf("<td>".(isset($contacto1->name)?$contacto1->name:' ')."</td>");
                    $tmp .= sprintf("<td>No Aplica</td>");
                    $tmp .= sprintf("<td>USD</td>");

                    if($t->transaction_type == 'v'){
                        $tmp .= sprintf("<td> +". number_format($t->amount_usd, 2) ."</td>");
                    }else{
                        $tmp .= sprintf("<td> -". number_format($t->amount_usd, 2) ."</td>");
                    }
                    $tmp .= sprintf("<td>CRYPTO TRADES</td>");
                    $tmp .= sprintf("<td>$t->type</td>");

                    if($t->transaction_type == 'v'){
                        $tmp .= sprintf("<td> -". $t->amount ."</td>");
                    }else{
                        $tmp .= sprintf("<td> +". $t->amount ."</td>");
                    }

                    $tmp .= sprintf("</tr>");

                    $total = $total + $t->amount_usd;
                    $tran =  $tran+1;
                }


                // CRIPTO MOVIMIENTOS INTERNOS
//                    foreach ($crptoIn as $t){
//
//                        $contacto1 = prime_trust_contacts::where('account_id',$t->acount_id_emisor)->first();
//                        $contacto2= prime_trust_contacts::where('account_id',$t->acount_id_receptor)->first();
//                        $asset= prime_trust_crypto_assets::where('asset_id',$t->asset_id)->first();
//
//                        $tmp .= sprintf("<tr>");
//                        $tmp .= sprintf("<td>$t->created_at</td>");
//                        $tmp .= sprintf("<td>".(isset($contacto1->name)?$contacto1->name:' ')."</td>");
//                        $tmp .= sprintf("<td>".(isset($contacto2->name)?$contacto2->name:' ')."</td>");
//                        $tmp .= sprintf("<td>$asset->asset_type</td>");
//                        $tmp .= sprintf("<td> -". $t->amount ."</td>");
//                        $tmp .= sprintf("<td>CRYPTO INTERNAS</td>");
//                        $tmp .= sprintf("<td>DEBITO</td>");
//                        $tmp .= sprintf("</tr>");
//
//                        $total = $total + $t->amount_usd;
//                        $tran =  $tran+1;
//                    }



                header("Content-Type:   application/vnd.ms-excel; charset=utf-8");
                header("Content-Disposition: attachment; filename=" . __('Resumen_trasferencias') . ".xls");  //File name extension was wrong
                header("Expires: 0");
                header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
                header("Cache-Control: private", false);
                echo "<table border='1'>$tmp</table>";

            }







        }catch (\Exception $e){

            $array = [
                'linea'=>$e->getLine(),
                'archivo'=>$e->getFile(),
                'mensaje'=>$e->getMessage(),
            ];
            dd($array);
        }
    }


    public function consultarSaldos(){

        $fpdf = new Fpdf();

        $font = 'Arial';
        $h = 4;
        $h1 = 6;
        $font_sm = 8;
        $font_bg = 14;
        $total = 0;
        $tran = 0;

        $fpdf->AddPage('l');
        $fpdf->SetAutoPageBreak(true);
        $fpdf->SetMargins(12, 12);

        $fpdf->Image(public_path('img/logo.png'), 5, 10, 100);

        $fpdf->SetFont($font, 'B', 8);
        $fpdf->setY(10);
        $fpdf->Cell(0, 10, Carbon::now()->format('d-m-Y h:i a'), 0, 0, 'R');

        $fpdf->setY(35);
        $fpdf->SetFillColor(8, 54, 103);
        $fpdf->SetTextColor(255, 255, 255);

        $fpdf->SetFont($font, 'B', 15);
        $fpdf->Cell(0, 7, strtoupper('SALDOS CLIENTES' ), 0, 0, 'C', 1);

        $pdfError = $fpdf;

        $cuentas = [];

        try{

            //Busqueda de todos los saldos de FIAT
            $url = '/v2/account-cash-totals?page%5Bnumber%5D=1&page%5Bsize%5D=100';
            while($url){
                $header['Content-Type'] = 'application/json';

                $response = Utils::curl($url, 'GET', [], $header);

                //Validación de errores, el primero es error de prime y el segundo error de CURL o de codigo
                if (!isset($response['data'])) {
                    if (isset($response['errors']))
                        throw new \Exception($response['errors'][0]['detail']);
                    else {
                        throw new \Exception($response['message']);
                    }
                }

                if (isset($response['links']['next'])){
                    $url = $response['links']['next'];
                }else{
                    $url = null;
                }

                foreach($response['data'] as $saldo){
                    $idCuenta = str_replace('/v2/accounts/','',$saldo['relationships']['account']['links']['related']);
                    $cuentas[$idCuenta][$saldo['attributes']['currency-type']] = $saldo['attributes']['disbursable'];
                }
            }

            //Busqueda de todos los saldos de Cripto
            $url = '/v2/account-asset-totals?page%5Bnumber%5D=1&page%5Bsize%5D=100';
            while($url){
                $header['Content-Type'] = 'application/json';

                $response = Utils::curl($url, 'GET', [], $header);

                //Validación de errores, el primero es error de prime y el segundo error de CURL o de codigo
                if (!isset($response['data'])) {
                    if (isset($response['errors']))
                        throw new \Exception($response['errors'][0]['detail']);
                    else {
                        throw new \Exception($response['message']);
                    }
                }

                if (isset($response['links']['next'])){
                    $url = $response['links']['next'];
                }else{
                    $url = null;
                }

                foreach($response['data'] as $saldo){
                    $idCuenta = str_replace('/v2/accounts/','',$saldo['relationships']['account']['links']['related']);
                    $cuentas[$idCuenta][$saldo['attributes']['name']] = $saldo['attributes']['disbursable'];
                }

            }


            $contactos = prime_trust_contacts::select('name','account_id','account_number')->where('status', 5)->where('subContact', 0)->whereIn('account_id',array_keys($cuentas))->get()->keyBy('account_id');

            $fpdf->setY(45);
            $fpdf->SetFont($font, 'B', 8);
            $fpdf->SetFillColor(218, 218, 214);
            $fpdf->SetTextColor(0, 0, 0);
            $fpdf->Cell(45, 7, strtoupper('Nombre'), 1, 0, 'C',1);
            $fpdf->Cell(35, 7, strtoupper(utf8_decode('Número de Cuenta')), 1, 0, 'C',1);
            $fpdf->Cell(34, 7, strtoupper('USD'), 1, 0, 'C',1);
            $fpdf->Cell(23, 7, strtoupper('EUR'), 1, 0, 'C',1);
            $fpdf->Cell(34, 7, strtoupper('BTC'), 1, 0, 'C',1);
            $fpdf->Cell(34, 7, strtoupper('ETH'), 1, 0, 'C',1);
            $fpdf->Cell(34, 7, strtoupper('USDT'), 1, 0, 'C',1);
            $fpdf->Cell(34, 7, strtoupper('USDC'), 1, 0, 'C',1);
            $fpdf->ln();


            $fpdf->SetFillColor(255, 255, 255);
            foreach ($contactos as $cliente){
                $fpdf->Cell(45, 7, (utf8_decode(strlen($cliente->name) > 23 ? (substr($cliente->name,0,23). '...'): ($cliente->name) )), 1, 0, 'C',1);
                $fpdf->Cell(35, 7, strtoupper(utf8_decode($cliente->account_number)), 1, 0, 'C',1);
                $fpdf->Cell(34, 7, (isset($cuentas[$cliente->account_id]['USD'])? number_format($cuentas[$cliente->account_id]['USD'],2) : '0'), 1, 0, 'C',1);
                $fpdf->Cell(23, 7, (isset($cuentas[$cliente->account_id]['EUR'])? number_format($cuentas[$cliente->account_id]['EUR'],2) : '0'), 1, 0, 'C',1);
                $fpdf->Cell(34, 7, (isset($cuentas[$cliente->account_id]['bitcoin'])? number_format($cuentas[$cliente->account_id]['bitcoin'],8) : '0'), 1, 0, 'C',1);
                $fpdf->Cell(34, 7, (isset($cuentas[$cliente->account_id]['ether'])? number_format($cuentas[$cliente->account_id]['ether'],8) : '0'), 1, 0, 'C',1);
                $fpdf->Cell(34, 7, (isset($cuentas[$cliente->account_id]['DA-USDT'])? number_format($cuentas[$cliente->account_id]['DA-USDT'],8) : '0'), 1, 0, 'C',1);
                $fpdf->Cell(34, 7, (isset($cuentas[$cliente->account_id]['DA-USDC'])? number_format($cuentas[$cliente->account_id]['DA-USDC'],8) : '0'), 1, 0, 'C',1);
                $fpdf->Ln();

                if ($fpdf->GetY() >= 180){
                    $fpdf->AddPage('l');
                    $fpdf->SetAutoPageBreak(true);
                    $fpdf->SetMargins(12, 12);

                    $fpdf->Image(public_path('img/logo.png'), 5, 10, 100);

                    $fpdf->SetFont($font, 'B', 8);
                    $fpdf->setY(10);
                    $fpdf->Cell(0, 10, Carbon::now()->format('d-m-Y h:i a'), 0, 0, 'R');

                    $fpdf->setY(35);
                    $fpdf->SetFillColor(8, 54, 103);
                    $fpdf->SetTextColor(255, 255, 255);


                    $fpdf->SetFont($font, 'B', 15);
                    $fpdf->Cell(0, 7, strtoupper('SALDOS CLIENTES' ), 0, 0, 'C', 1);
                    $fpdf->setY(45);
                    $fpdf->SetFont($font, 'B', 8);

                    $fpdf->SetFillColor(218, 218, 214);
                    $fpdf->SetTextColor(0, 0, 0);
                    $fpdf->Cell(45, 7, strtoupper('Nombre'), 1, 0, 'C',1);
                    $fpdf->Cell(35, 7, strtoupper(utf8_decode('Número de Cuenta')), 1, 0, 'C',1);
                    $fpdf->Cell(34, 7, strtoupper('USD'), 1, 0, 'C',1);
                    $fpdf->Cell(23, 7, strtoupper('EUR'), 1, 0, 'C',1);
                    $fpdf->Cell(34, 7, strtoupper('BTC'), 1, 0, 'C',1);
                    $fpdf->Cell(34, 7, strtoupper('ETH'), 1, 0, 'C',1);
                    $fpdf->Cell(34, 7, strtoupper('USDT'), 1, 0, 'C',1);
                    $fpdf->Cell(34, 7, strtoupper('USDC'), 1, 0, 'C',1);
                    $fpdf->ln();
                    $fpdf->SetFillColor(255, 255, 255);

                }
            }
        }catch (\Exception $e){
            Utils::crearAudExcep($e);
            $pdfError->Output('', "Consulta de Saldos", true);
        }

        return $fpdf->Output('', "Consulta de Saldos", true);

    }

    public function consultarSaldoCliente($idContacto){

        $fpdf = new Fpdf();

        $font = 'Arial';
        $h = 4;
        $h1 = 6;
        $font_sm = 8;
        $font_bg = 14;
        $total = 0;
        $tran = 0;

        $fpdf->AddPage('l');
        $fpdf->SetAutoPageBreak(true);
        $fpdf->SetMargins(12, 12);

        $fpdf->Image(public_path('img/logo.png'), 5, 10, 100);

        $fpdf->SetFont($font, 'B', 8);
        $fpdf->setY(10);
        $fpdf->Cell(0, 10, Carbon::now()->format('d-m-Y h:i a'), 0, 0, 'R');

        $fpdf->setY(35);
        $fpdf->SetFillColor(8, 54, 103);
        $fpdf->SetTextColor(255, 255, 255);

        $contacto = prime_trust_contacts::select('account_number','name','account_id')->where('contact_id',$idContacto)->first();

        if (!isset($contacto)){
            throw new \Exception('No se encontró el contacto solicitado');
        }

        $fpdf->SetFont($font, 'B', 15);
        $fpdf->Cell(0, 7, strtoupper('SALDO DE '. $contacto->name ), 0, 0, 'C', 1);

        $pdfError = $fpdf;

        $cuentas = [];

        try{

            //Busqueda de la cuenta
            $response = Utils::curl(('/v2/accounts/' . $contacto->account_id), 'GET', null, []);

            if (!isset($response['data'])) {
                if (isset($response['errors']))
                    throw new \Exception($response['errors'][0]['detail']);
                else {
                    throw new \Exception($response['message']);
                }
            }

            $saldosFiat = [];

            //Busqueda del total de fondos en FIAT
            $response2 = Utils::curl($response['data']['relationships']['account-cash-totals']['links']['related'], 'GET', null, []);

            if (!isset($response2['data'])) {
                if (isset($response2['errors']))
                    throw new \Exception($response2['errors'][0]['detail']);
                else {
                    throw new \Exception($response2['message']);
                }
            }
            foreach ($response2['data'] as $fiat){
                $saldosFiat[$fiat['attributes']['currency-type']] = ['disbursable'=> $fiat['attributes']['disbursable'],'pending_transfer'=>$fiat['attributes']['pending-transfer'],'contingent'=>$fiat['attributes']['contingent-hold']];
            }

            $saldosCrypto = [];

            //Busqueda del total de fondos en Cripto
            $response3 = Utils::curl($response['data']['relationships']['account-asset-totals']['links']['related'], 'GET', null, []);

            if (!isset($response3['data'])) {
                if (isset($response3['errors']))
                    throw new \Exception($response3['errors'][0]['detail']);
                else {
                    throw new \Exception($response3['message']);
                }
            }

            foreach ($response3['data'] as $cripto){
                $saldosCrypto[$cripto['attributes']['name']] = ['contingent'=>$cripto['attributes']['contingent-hold'],'disbursable'=> $cripto['attributes']['disbursable'],'disbursable_cold'=>$cripto['attributes']['settled-cold'],'pending_cold'=>$cripto['attributes']['pending-transfer-cold'],'pending_transfer'=>$cripto['attributes']['pending-transfer'],'disbursable_hot'=>$cripto['attributes']['disbursable-hot'], 'pending_hot'=>$cripto['attributes']['pending-transfer-hot']];
            }

            //Primero Muestro saldo en Fiat
            $fpdf->setY(45);
            $fpdf->SetFont($font, 'B', 8);
            $fpdf->SetFillColor(218, 218, 214);
            $fpdf->SetTextColor(0, 0, 0);
            $fpdf->Cell(0, 7, strtoupper('SALDO EN MONEDAS FIAT'), 1, 0, 'C',1);
            $fpdf->ln();

            $fpdf->Cell(45, 7, strtoupper('Moneda'), 1, 0, 'C',1);
            $fpdf->Cell(57, 7, strtoupper(utf8_decode('Saldo Total')), 1, 0, 'C',1);
            $fpdf->Cell(56, 7, strtoupper('Saldo Diferido'), 1, 0, 'C',1);
            $fpdf->Cell(56, 7, strtoupper('Saldo Bloqueado'), 1, 0, 'C',1);
            $fpdf->Cell(0 , 7, strtoupper('Saldo Disponible'), 1, 0, 'C',1);
            $fpdf->ln();

            foreach ($saldosFiat as $sal => $valores){
                $fpdf->SetFillColor(255, 255, 255);
                $fpdf->Cell(45, 7, strtoupper($sal), 1, 0, 'C',1);
                $fpdf->Cell(57, 7, number_format($valores['disbursable'] + $valores['contingent'] + $valores['pending_transfer'],2), 1, 0, 'C',1);
                $fpdf->Cell(56, 7, number_format($valores['contingent'],2), 1, 0, 'C',1);
                $fpdf->Cell(56, 7, number_format($valores['pending_transfer'],2), 1, 0, 'C',1);
                $fpdf->Cell(0, 7, number_format($valores['disbursable'],2), 1, 0, 'C',1);
                $fpdf->ln();
            }

            $fpdf->ln();
            $fpdf->SetFont($font, 'B', 8);
            $fpdf->SetFillColor(218, 218, 214);
            $fpdf->SetTextColor(0, 0, 0);
            $fpdf->Cell(0, 7, strtoupper('SALDO EN Cripto Monedas'), 1, 0, 'C',1);
            $fpdf->ln();
            $fpdf->Cell(25, 7, strtoupper('Moneda'), 1, 0, 'C',1);
            $fpdf->Cell(40, 7, strtoupper(utf8_decode('Saldo Total')), 1, 0, 'C',1);
            $fpdf->Cell(40, 7, strtoupper('Saldo Diferido'), 1, 0, 'C',1);
            $fpdf->Cell(40, 7, strtoupper('Saldo cold Wallet'), 1, 0, 'C',1);
            $fpdf->Cell(40, 7, strtoupper('Bloqueado Cold'), 1, 0, 'C',1);
            $fpdf->Cell(40, 7, strtoupper('Saldo hot wallet'), 1, 0, 'C',1);
            $fpdf->Cell(0, 7, strtoupper('Bloqueado Hot'), 1, 0, 'C',1);
            $fpdf->ln();

            $asset = prime_trust_crypto_assets::where('status', 1)->select('name', 'formated_name')->get()->keyBy('name');

            foreach ($saldosCrypto as $sal => $valores){
                $fpdf->SetFillColor(255, 255, 255);
                $fpdf->Cell(25, 7, strtoupper((isset($asset[$sal])?$asset[$sal]->formated_name:$sal)), 1, 0, 'C',1);
                $fpdf->Cell(40, 7,  number_format($valores['disbursable'] + $valores['contingent'] + $valores['pending_transfer'],8), 1, 0, 'C',1);
                $fpdf->Cell(40, 7, number_format($valores['contingent'],8), 1, 0, 'C',1);
                $fpdf->Cell(40, 7, number_format($valores['disbursable_cold'],8), 1, 0, 'C',1);
                $fpdf->Cell(40, 7, number_format($valores['pending_cold'],8), 1, 0, 'C',1);
                $fpdf->Cell(40, 7, number_format($valores['disbursable_hot'],8), 1, 0, 'C',1);
                $fpdf->Cell(0, 7, number_format($valores['pending_hot'],8), 1, 0, 'C',1);
                $fpdf->ln();
            }

        }catch (\Exception $e){
            Utils::crearAudExcep($e);
            $pdfError->Output('', "Consulta de Saldos", true);
        }

        return $fpdf->Output('', "Consulta de Saldos", true);

    }

}
