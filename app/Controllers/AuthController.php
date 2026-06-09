<?php
namespace App\Controllers;
use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

use App\Models\UserModel; 

class AuthController extends BaseController
{
    function __construct()
    {
        helper('form');
        $this->userModel = new UserModel();
    }

    protected $userModel;

    public function login()
    {
                    // Kalau sudah login, langsung ke home
                    if (session()->get('isLoggedIn')) {
                    return redirect()->to(base_url('/'));
                }

                    // Kalau GET, tampilkan form login saja
                    if ($this->request->getMethod() !== 'post') {
                    return view('v_login');
                }

                // Proses POST
         $rules = [
                'username' => 'required|min_length[6]',
                'password' => 'required|min_length[7]|numeric',
            ];
        
        if ($this->validate($rules)) {
        
            // $rules = [
            //     'username' => 'required|min_length[6]',
            //     'password' => 'required|min_length[7]|numeric',
            // ];
            $username = $this->request->getVar('username');
            $password = $this->request->getVar('password');
            $dataUser = $this->userModel ->where(['username' => $username])->first();

            // $dataUser = [
            //     'username' => 'april', 
            //     'password' => '202cb962ac59075b964b07152d234b70', // passw 123
            //     'role'     => 'admin',
            //     'email'    => 'april@email.com',
            // ];

            if ($dataUser) {
	            if (password_verify($password, $dataUser['password'])) {
                    session()->set([
                        'username'   => $dataUser['username'],
                        'role'       => $dataUser['role'],
                        'email'      => $dataUser['email'],      
                        'login_time' => date('Y-m-d H:i:s'),     
                        'isLoggedIn' => TRUE,
                    ]);
                    return redirect()->to(base_url('/'));
                } else {
                    session()->setFlashdata('failed', 'Username & Password Salah');
                    return redirect()->back();
                }
            } else {
                session()->setFlashdata('failed', 'Username Tidak Ditemukan');
                return redirect()->back();
            }
        } else 
        {
            session()->setFlashdata('failed', $this->validator->listErrors());
            return redirect()->back();
        }
    }

    public function logout()
    {
        session()->destroy();
        return redirect()->to('login');
    }
}

