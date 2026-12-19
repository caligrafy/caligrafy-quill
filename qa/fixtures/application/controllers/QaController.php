<?php
// QA-only controller, copied into application/ by qa/run.sh. Never shipped.

use Caligrafy\Controller;

class QaController extends Controller {

    // a page of the site.pug master whose controller passes nothing (no $authorized): the top bar asks the session
    public function bare()
    {
        return view('Qa/bare');
    }

    public function upload()
    {
        $url = uploadFile($this->request->files('f'));
        return api(array('url' => $url));
    }

    public function books()
    {
        return api(array('ok' => true, 'id' => $this->request->fetch('id')));
    }

    // the home page with the install to home screen module
    public function install()
    {
        return view('default/index', array('install' => true));
    }

    // a PHP fatal error (class redeclared at compile time)
    public function fatal()
    {
        echo 'PARTIAL-PAGE';
        $twice = tempnam(sys_get_temp_dir(), 'qa');
        file_put_contents($twice, '<?php class QaFatalTwice {} class QaFatalTwice {}');
        require $twice;
    }

    // an uncaught Error (not an Exception, so the try/catch of web.php does not see it)
    public function boom()
    {
        qa_undefined_function_with_secret_name();
    }
}
