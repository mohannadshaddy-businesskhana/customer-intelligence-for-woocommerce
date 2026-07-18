import { useState, useEffect } from '@wordpress/element';
import Dashboard from './pages/Dashboard';
import RFMMatrix from './pages/RFMMatrix';
import CustomerDetail from './pages/CustomerDetail';
import CohortAnalysis from './pages/CohortAnalysis';
import Segments from './pages/Segments';
import ChurnRisk from './pages/ChurnRisk';
import Customers from './pages/Customers';
import Settings from './pages/Settings';

const pageMap = {
    'cintel-dashboard': Dashboard,
    'cintel-rfm-matrix': RFMMatrix,
    'cintel-segments': Segments,
    'cintel-cohorts': CohortAnalysis,
    'cintel-churn-risk': ChurnRisk,
    'cintel-customers': Customers,
    'cintel-settings': Settings,
};

export default function App() {
    const [currentPage, setCurrentPage] = useState(window.wciData?.currentPage || 'cintel-dashboard');
    const [customerId, setCustomerId] = useState(null);

    useEffect(() => {
        const params = new URLSearchParams(window.location.search);
        const page = params.get('page') || 'cintel-dashboard';
        const cid = params.get('customer_id');
        setCurrentPage(page);
        if (cid) setCustomerId(parseInt(cid, 10));
    }, []);

    if (customerId) {
        return <CustomerDetail customerId={customerId} onBack={() => setCustomerId(null)} />;
    }

    const PageComponent = pageMap[currentPage] || Dashboard;
    return <PageComponent onViewCustomer={(id) => setCustomerId(id)} />;
}
