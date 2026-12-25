<?php
declare(strict_types=1);
namespace App\Controllers;
use CodeIgniter\HTTP\RedirectResponse;
final class LanguageController extends BaseController
{
    public function switch(): RedirectResponse
    {
        $locale=(string)$this->request->getPost('locale');
        try{(new \App\Libraries\LanguageService())->setForUser((int)session('user_id'),$locale);return redirect()->back()->with('success','Bahasa antarmuka diperbarui.');}
        catch(\InvalidArgumentException $e){return redirect()->back()->with('error',$e->getMessage());}
    }
}
